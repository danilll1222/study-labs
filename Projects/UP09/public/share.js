// Копируем только адрес исходной формы без параметров расчёта.
const copyButton = document.querySelector('#copy-link');
copyButton.addEventListener('click', async () => {
    const message = document.querySelector('#copy-note');
    try {
        await navigator.clipboard.writeText(copyButton.dataset.url);
        message.textContent = 'Ссылка скопирована.';
    } catch {
        message.textContent = 'Скопируйте адрес ссылки выше через контекстное меню.';
    }
});
