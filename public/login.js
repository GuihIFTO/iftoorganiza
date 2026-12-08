const login = document.querySelector('#google-login');
const status = document.querySelector('#login-status');
const script = document.createElement('script');
script.src = 'https://accounts.google.com/gsi/client';
script.async = true;
script.addEventListener('load', () => {
  google.accounts.id.initialize({
    client_id: login.dataset.clientId,
    nonce: login.dataset.nonce,
    callback: async ({ credential }) => {
      status.textContent = 'Entrando…';
      try {
        const response = await fetch('/api/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ credential, turnstile: window.turnstile?.getResponse() }),
        });
        if (response.ok) {
          location.replace('/');
          return;
        }
        // O código da Cloudflare vale uma vez: qualquer recusa pede uma nova verificação.
        window.turnstile?.reset();
        if (response.status === 422) {
          status.textContent = 'Conclua a verificação da Cloudflare e clique em continuar com o Google outra vez.';
          return;
        }
        if (response.status === 429) {
          status.textContent = 'Muitas tentativas seguidas. Aguarde um minuto.';
          return;
        }
        if (response.status === 403) {
          status.textContent = 'Escolha uma conta institucional do IFTO para entrar.';
          return;
        }
      } catch {
        // Keep the button available when the network is interrupted.
      }
      status.textContent = 'Não foi possível entrar. Atualize a página e tente novamente.';
    },
  });
  google.accounts.id.renderButton(login, { theme: 'outline', size: 'large', text: 'continue_with', locale: 'pt-BR' });
  status.textContent = '';
});
script.addEventListener('error', () => {
  status.textContent = 'Não foi possível carregar o login do Google. Atualize a página e tente novamente.';
});
document.head.append(script);
