<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prime Clube - Sistema de Fidelização</title>
    <link rel="icon" type="image/png" href="/frontend/img/logo.png">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f5f5f7;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            text-align: center;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 60px 40px;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            max-width: 1000px;
            width: 100%;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: #2f55d4;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo i {
            font-size: 40px;
            color: white;
        }

        h1 {
            color: #1f2937;
            margin-bottom: 12px;
            font-size: 3em;
            font-weight: 800;
            background: #2f55d4;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .subtitle {
            color: #6b7280;
            font-size: 1.3em;
            margin-bottom: 40px;
            font-weight: 500;
        }

        .status-badge {
            display: inline-block;
            background: #10b981;
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            margin-bottom: 40px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.8;
            }
        }

        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin: 40px 0;
        }

        .feature-card {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            padding: 32px 24px;
            border-radius: 16px;
            text-decoration: none;
            color: #1f2937;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: #2f55d4;
            opacity: 0;
            transition: opacity 0.3s;
            z-index: 0;
        }

        .feature-card:hover::before {
            opacity: 0.05;
        }

        .feature-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(102, 126, 234, 0.2);
            border-color: #2f55d4;
        }

        .feature-card > * {
            position: relative;
            z-index: 1;
        }

        .feature-icon {
            font-size: 2.5em;
            margin-bottom: 16px;
            background: #2f55d4;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .feature-title {
            font-weight: 700;
            font-size: 1.2em;
            margin-bottom: 8px;
            color: #1f2937;
        }

        .feature-desc {
            font-size: 0.95em;
            color: #6b7280;
            line-height: 1.5;
        }

        .footer-links {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: #2f55d4;
            text-decoration: none;
            font-size: 0.95em;
            font-weight: 500;
            transition: all 0.2s;
        }

        .footer-links a:hover {
            color: #2745ae;
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container {
                padding: 40px 24px;
            }

            h1 {
                font-size: 2.2em;
            }

            .subtitle {
                font-size: 1.1em;
            }

            .features {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .footer-links {
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <i class="fas fa-award"></i>
        </div>
        
        <h1>🎯 Prime Clube</h1>
        <p class="subtitle">Sistema de Fidelização Digital</p>
        
        <div class="status-badge">
            <i class="fas fa-check-circle"></i> Sistema Online e Funcionando
        </div>

        <div class="features">
            <a href="/register-company.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-store"></i>
                </div>
                <div class="feature-title">Cadastrar Empresa</div>
                <div class="feature-desc">Registre seu estabelecimento e comece a fidelizar</div>
            </a>

            <a href="/register.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="feature-title">Cadastro Cliente</div>
                <div class="feature-desc">Crie sua conta e acumule pontos</div>
            </a>

            <a href="/profile-client.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="feature-title">Perfil Cliente</div>
                <div class="feature-desc">Gerencie sua conta e benefícios</div>
            </a>

            <a href="/pontos.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="feature-title">Meus Pontos</div>
                <div class="feature-desc">Acompanhe seus pontos e recompensas</div>
            </a>

            <a href="/planos.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="feature-title">Planos</div>
                <div class="feature-desc">Conheça nossos planos de assinatura</div>
            </a>

            <a href="/estabelecimentos.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <div class="feature-title">Estabelecimentos</div>
                <div class="feature-desc">Encontre parceiros próximos a você</div>
            </a>

            <a href="/app.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <div class="feature-title">Aplicativo</div>
                <div class="feature-desc">Acesse o app mobile completo</div>
            </a>

            <a href="/admin.html" class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-cog"></i>
                </div>
                <div class="feature-title">Administração</div>
                <div class="feature-desc">Painel administrativo do sistema</div>
            </a>
        </div>

        <div class="footer-links">
            <a href="/privacidade.html">
                <i class="fas fa-shield-alt"></i> Privacidade
            </a>
            <a href="/faq.html">
                <i class="fas fa-question-circle"></i> FAQ
            </a>
            <a href="/contato.html">
                <i class="fas fa-envelope"></i> Contato
            </a>
            <a href="/api/health">
                <i class="fas fa-heartbeat"></i> API Status
            </a>
        </div>
    </div>
</body>
</html>
