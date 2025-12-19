const API = '/api';

async function searchBooks() {
    const author = document.getElementById('search-author').value;
    const res = await fetch(`${API}/physical/search?author=${encodeURIComponent(author)}`);
    const books = await res.json();
    const div = document.getElementById('search-results');
    div.innerHTML = books.map(b => `<p><b>${b.title}</b> — ${b.author} (${b.status})</p>`).join('');
}

async function getBook() {
    const inv = document.getElementById('inventory').value;
    const res = await fetch(`${API}/physical/book/${inv}`);
    const book = await res.json();
    document.getElementById('book-info').innerHTML = book.error ? book.error : 
        `<p><b>${book.title}</b> (${book.author})<br>Статус: ${book.status}<br>Местоположение: ${book.location}</p>`;
}

async function loanBook() {
    const inv = document.getElementById('loan-inventory').value;
    const card = document.getElementById('reader-card').value;
    const res = await fetch(`${API}/physical/loan`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({inventory_number: inv, reader_card: card})
    });
    const data = await res.json();
    document.getElementById('loan-result').textContent = data.message;
}

async function returnBook() {
    const inv = document.getElementById('loan-inventory').value;
    const res = await fetch(`${API}/physical/return`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({inventory_number: inv})
    });
    const data = await res.json();
    document.getElementById('loan-result').textContent = data.message;
}

async function loadDigital() {
    const res = await fetch(`${API}/digital/resources`);
    const resources = await res.json();
    const div = document.getElementById('digital-list');
    div.innerHTML = resources.map(r => `
        <p><b>${r.title}</b> (${r.format})
        <button onclick="downloadDigital('${r.id}')">Скачать</button></p>
    `).join('');
}

async function downloadDigital(id) {
    const card = prompt('Введите читательский билет');
    if (!card) return;
    await fetch(`${API}/digital/download/${id}`, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({reader_card: card})
    });
    alert('Скачивание зафиксировано (в реальности — ссылка на файл)');
}

function showReport() {
    document.getElementById('report-frame').src = `${API}/report`;
}

loadDigital();