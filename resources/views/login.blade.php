<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="strict-origin-when-cross-origin">
  <title>Entrar | IFTO Organiza</title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg">
  <link rel="stylesheet" href="/login.css">
  @if ($turnstileKey)
  <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
  @endif
  <script src="/login.js?v=2" defer></script>
</head>
<body>
  <main class="login-card">
    <div class="brand" aria-label="IFTO Organiza">
      <svg viewBox="0 0 44 44" aria-hidden="true"><circle cx="11" cy="11" r="9" fill="#cf2027"/><rect x="23" y="2" width="19" height="18" rx="4" fill="#2d9b4b"/><rect x="2" y="23" width="18" height="19" rx="4" fill="#2d9b4b"/><rect x="23" y="23" width="19" height="19" rx="4" fill="#2d9b4b"/></svg>
      <span>IFTO <strong>Organiza</strong></span>
    </div>
    <p class="eyebrow">ORGANIZAÇÃO ACADÊMICA</p>
    <h1>Seu espaço de estudos</h1>
    <p>Entre com sua conta institucional do IFTO, como <strong>@estudante.ifto.edu.br</strong> ou <strong>@ifto.edu.br</strong>. O acesso é automático.</p>
    @if ($turnstileKey)
    <p>Conclua a verificação abaixo antes de continuar com o Google.</p>
    <div class="cf-turnstile" data-sitekey="{{ $turnstileKey }}" data-language="pt-br"></div>
    @endif
    <div id="google-login" data-client-id="{{ $clientId }}" data-nonce="{{ $nonce }}"></div>
    <p id="login-status" role="status" aria-live="polite">Carregando o login do Google…</p>
    <p><a href="/privacidade">Política de privacidade</a></p>
    <noscript>Ative o JavaScript no navegador para entrar.</noscript>
  </main>
</body>
</html>
