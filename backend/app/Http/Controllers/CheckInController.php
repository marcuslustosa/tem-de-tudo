<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\QRCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode as QrCodeGenerator;

class CheckInController extends Controller
{
    /**
     * Gerar QR Code para empresa
     */
    public function gerarQRCode(Request $request)
    {
        $user = $request->user();
        
        if ($user->perfil !== 'empresa' || !$user->empresa) {
            return response()->json([
                'success' => false,
                'message' => 'Acesso negado'
            ], 403);
        }

        $empresa = $user->empresa;

        // Criar ou atualizar QR Code da empresa (campos corretos da tabela)
        $qrCode = QRCode::updateOrCreate(
            ['empresa_id' => $empresa->id],
            [
                'code' => QRCode::gerarCodigoUnico($empresa->id),
                'name' => 'QR Code Principal',
                'active' => true,
            ]
        );

        // String do QR Code é o próprio código (cliente escaneará e enviará para /api/cliente/escanear-qrcode)
        $qr_string = $qrCode->code;

        // Gerar imagem do QR Code
        $qr_image = QrCodeGenerator::format('png')
                                   ->size(300)
                                   ->margin(1)
                                   ->generate($qr_string);

        // Salvar imagem
        $filename = "qrcodes/empresa_{$empresa->id}.png";
        Storage::disk('public')->put($filename, $qr_image);

        return response()->json([
            'success' => true,
            'qr_code' => [
                'id' => $qrCode->id,
                'code' => $qrCode->code,
                'string' => $qr_string,
                'imagem_url' => Storage::url($filename),
                'empresa' => $empresa->only(['id', 'nome'])
            ]
        ]);
    }

    /**
     * Histórico de check-ins do usuário
     */
    public function meuHistorico(Request $request)
    {
        $user = $request->user();
        
        $checkins = $user->checkIns()
                         ->with(['empresa:id,nome,logo'])
                         ->orderBy('created_at', 'desc')
                         ->paginate(20);

        return response()->json([
            'success' => true,
            'checkins' => $checkins->items(),
            'estatisticas' => [
                'total_checkins' => $user->checkIns()->count(),
                'empresas_visitadas' => $user->checkIns()->distinct('empresa_id')->count(),
                'pontos_checkins' => $user->checkIns()->sum('pontos_ganhos'),
                'dias_consecutivos' => $user->dias_consecutivos
            ],
            'pagination' => [
                'current_page' => $checkins->currentPage(),
                'total_pages' => $checkins->lastPage(),
                'total' => $checkins->total()
            ]
        ]);
    }

    /**
     * Check-ins de uma empresa (para proprietário)
     */
    public function checkinsEmpresa(Request $request)
    {
        $user = $request->user();
        
        if ($user->perfil !== 'empresa' || !$user->empresa) {
            return response()->json([
                'success' => false,
                'message' => 'Acesso negado'
            ], 403);
        }

        $empresa = $user->empresa;
        
        $checkins = $empresa->checkins()
                           ->with(['user:id,name,email'])
                           ->orderBy('created_at', 'desc')
                           ->paginate(50);

        // Estatísticas
        $hoje = now()->startOfDay();
        $este_mes = now()->startOfMonth();
        
        $stats = [
            'hoje' => $empresa->checkins()->whereDate('created_at', $hoje)->count(),
            'este_mes' => $empresa->checkins()->where('created_at', '>=', $este_mes)->count(),
            'total' => $empresa->checkins()->count(),
            'pontos_distribuidos_mes' => $empresa->checkins()->where('created_at', '>=', $este_mes)->sum('pontos_ganhos'),
            'clientes_unicos_mes' => $empresa->checkins()->where('created_at', '>=', $este_mes)->distinct('user_id')->count()
        ];

        return response()->json([
            'success' => true,
            'checkins' => $checkins->items(),
            'estatisticas' => $stats,
            'pagination' => [
                'current_page' => $checkins->currentPage(),
                'total_pages' => $checkins->lastPage(),
                'total' => $checkins->total()
            ]
        ]);
    }

    /**
     * Decodificar QR Code
     */
    private function decodificarQRCode($qr_string)
    {
        try {
            $decoded = json_decode(base64_decode($qr_string), true);
            
            if (!$decoded || !isset($decoded['type']) || $decoded['type'] !== 'checkin') {
                return null;
            }

            // Verificar se QR Code existe e está ativo
            if (isset($decoded['qr_code_id'])) {
                $qrCode = QRCode::find($decoded['qr_code_id']);
                
                if (!$qrCode || !$qrCode->active) {
                    return null;
                }
            }

            return $decoded;

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Gerar código único para QR Code (legado - use QRCode::gerarCodigoUnico())
     */
    private function gerarCodigoUnico()
    {
        do {
            $codigo = 'QR' . strtoupper(uniqid()) . rand(1000, 9999);
        } while (QRCode::where('code', $codigo)->exists());

        return $codigo;
    }

    /**
     * Validar QR Code (para teste)
     */
    public function validarQRCode(Request $request)
    {
        $request->validate([
            'qr_code' => 'required|string'
        ]);

        $qr_info = $this->decodificarQRCode($request->qr_code);
        
        if (!$qr_info) {
            return response()->json([
                'success' => false,
                'message' => 'QR Code inválido ou expirado'
            ]);
        }

        $empresa = Empresa::find($qr_info['empresa_id']);
        
        return response()->json([
            'success' => true,
            'message' => 'QR Code válido',
            'empresa' => $empresa->only(['id', 'nome', 'logo', 'endereco'])
        ]);
    }
}