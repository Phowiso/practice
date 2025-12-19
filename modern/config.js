module.exports = {
    legacySoapUrl: 'http://localhost:8000/legacy/soap-server.php?wsdl',
    legacyBaseUrl: 'http://localhost:8000/legacy',
    port: 3000,
    dataDir: __dirname + '/data',
    digitalResources: [
        { id: 'ebook-001', title: 'Введение в веб-программирование', format: 'PDF', url: '/files/intro-web.pdf' },
        { id: 'ebook-002', title: 'Алгоритмы и структуры данных', format: 'EPUB', url: '/files/algorithms.epub' }
    ]
};