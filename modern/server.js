const express = require('express');
const soap = require('soap');
const fs = require('fs-extra');
const path = require('path');
const config = require('./config.js');

const app = express();
app.use(express.json());
app.use(express.static(path.join(__dirname, '../public')));

// JSON-БД
const resourcesPath = path.join(config.dataDir, 'digital-resources.json');
const logsPath = path.join(config.dataDir, 'download-logs.json');
fs.ensureFileSync(resourcesPath);
fs.ensureFileSync(logsPath);
if (!fs.readJsonSync(resourcesPath, { throws: false })) {
    fs.writeJsonSync(resourcesPath, config.digitalResources);
}
if (!fs.readJsonSync(logsPath, { throws: false })) {
    fs.writeJsonSync(logsPath, []);
}

// Проверка доступности legacy при старте
let soapClient = null;
soap.createClient(config.legacySoapUrl, (err, client) => {
    if (err) {
        console.error('Legacy SOAP недоступен:', err);
        process.exit(1);
    }
    soapClient = client;
    console.log('Legacy SOAP подключён');
});

// REST-прокси для legacy
app.get('/api/physical/book/:inventory', async (req, res) => {
    try {
        const result = await soapClient.getBookByInventoryAsync({ inventory_number: req.params.inventory });
        res.json(result[0]);
    } catch (e) { res.status(500).json({ error: e.message }); }
});

app.get('/api/physical/search', async (req, res) => {
    try {
        const result = await soapClient.searchBooksByAuthorAsync({ author_name: req.query.author });
        res.json(result[0]);
    } catch (e) { res.status(500).json({ error: e.message }); }
});

app.post('/api/physical/loan', async (req, res) => {
    try {
        const result = await soapClient.registerLoanAsync(req.body);
        res.json(result[0]);
    } catch (e) { res.status(500).json({ error: e.message }); }
});

app.post('/api/physical/return', async (req, res) => {
    try {
        const result = await soapClient.returnBookAsync(req.body);
        res.json(result[0]);
    } catch (e) { res.status(500).json({ error: e.message }); }
});

// Цифровые ресурсы
app.get('/api/digital/resources', (req, res) => {
    res.json(fs.readJsonSync(resourcesPath));
});

app.post('/api/digital/download/:id', (req, res) => {
    const logs = fs.readJsonSync(logsPath);
    logs.push({ resource_id: req.params.id, reader_card: req.body.reader_card, date: new Date().toISOString() });
    fs.writeJsonSync(logsPath, logs);
    res.json({ success: true });
});

// Прокси для отчёта
app.get('/api/report', (req, res) => {
    res.redirect(config.legacyBaseUrl + '/report.php?format=html');
});

app.listen(config.port, () => {
    console.log(`Modern сервер на http://localhost:${config.port}`);
});