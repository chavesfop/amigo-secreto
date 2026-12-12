const copyButton = document.querySelector('#copy-token');
const tokenInput = document.querySelector('#issued-token');
const copyStatus = document.querySelector('#copy-status');

if (copyButton && tokenInput && copyStatus) {
    copyButton.hidden = false;

    copyButton.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(tokenInput.value);
            copyStatus.textContent = 'Token copiado.';
        } catch {
            tokenInput.focus();
            tokenInput.select();
            copyStatus.textContent = 'Token selecionado. Use a opção de copiar do seu dispositivo.';
        }
    });
}
