<?php

namespace App\Services;

use App\Models\WebhookSaida;
use App\Models\WebhookLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    /**
     * Dispara todos os webhooks cadastrados para o evento informado.
     *
     * @param  string    $evento   Ex: 'checkin', 'resgate', 'nivel_up', 'badge'
     * @param  array     $payload  Dados do evento
     * @param  int|null  $empresaId  Limitar ao webhook da empresa (opcional)
     */
    public function disparar(string $evento, array $payload, ?int $empresaId = null): void
    {
        // Webhook e da empresa: evento sem empresa nao tem destinatario legitimo.
        if ($empresaId === null) {
            return;
        }

        $webhooks = WebhookSaida::whereTrue('ativo')
            ->whereJsonContains('eventos', $evento)
            ->where('empresa_id', $empresaId)
            ->get();

        foreach ($webhooks as $webhook) {
            $this->enviar($webhook, $evento, $payload);
        }
    }

    public static function urlPublica(string $url): bool
    {
        $partes = parse_url($url);
        if (!is_array($partes) || ($partes['scheme'] ?? '') !== 'https' || empty($partes['host'])) {
            return false;
        }

        $host = trim($partes['host'], '[]');
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }

    private function enviar(WebhookSaida $webhook, string $evento, array $payload): void
    {
        // Revalida no envio: o DNS pode ter mudado desde o cadastro.
        if (!self::urlPublica($webhook->url)) {
            Log::warning('Webhook ignorado: URL não publica', ['webhook_id' => $webhook->id]);
            return;
        }

        $body = [
            'evento'     => $evento,
            'timestamp'  => now()->toIso8601String(),
            'payload'    => $payload,
        ];

        $headers = ['Content-Type' => 'application/json'];

        if ($webhook->segredo) {
            $assinatura = hash_hmac('sha256', json_encode($body), $webhook->segredo);
            $headers['X-TDT-Signature'] = "sha256={$assinatura}";
        }

        $statusHttp = null;
        $resposta   = null;
        $sucesso    = false;

        try {
            $response = Http::timeout(5)
                ->withoutRedirecting()
                ->withHeaders($headers)
                ->post($webhook->url, $body);

            $statusHttp = $response->status();
            $resposta   = substr($response->body(), 0, 500);
            $sucesso    = $response->successful();
        } catch (\Throwable $e) {
            $resposta = $e->getMessage();
            Log::warning("Webhook falhou [{$webhook->url}]: {$e->getMessage()}");
        }

        WebhookLog::create([
            'webhook_id'  => $webhook->id,
            'evento'      => $evento,
            'payload'     => $body,
            'status_http' => $statusHttp,
            'resposta'    => $resposta,
            'sucesso'     => $sucesso,
            'tentativas'  => 1,
            'enviado_em'  => now(),
        ]);
    }
}
