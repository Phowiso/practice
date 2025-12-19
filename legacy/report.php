<?php
$db = new PDO('sqlite:' . __DIR__ . '/db.sqlite');

$query = "SELECT pb.title, pb.author, pb.inventory_number, pl.reader_card, pl.date_taken,
                 (julianday('now') - julianday(pl.date_taken) - 14) AS days_overdue
          FROM physical_loans pl
          JOIN physical_books pb ON pl.book_id = pb.id
          WHERE pl.date_returned IS NULL
            AND julianday('now') - julianday(pl.date_taken) > 14";

$rows = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

$xml = new SimpleXMLElement('<OverdueReport/>');
$xml->addChild('generated', date('Y-m-d H:i'));
$loans = $xml->addChild('Loans');
foreach ($rows as $row) {
    $loan = $loans->addChild('Loan');
    $loan->addChild('title', htmlspecialchars($row['title']));
    $loan->addChild('author', htmlspecialchars($row['author']));
    $loan->addChild('inventory_number', $row['inventory_number']);
    $loan->addChild('reader_card', $row['reader_card']);
    $loan->addChild('date_taken', $row['date_taken']);
    $loan->addChild('days_overdue', max(0, (int)$row['days_overdue']));
}

$xmlString = $xml->asXML();

$format = $_GET['format'] ?? 'html';

if ($format === 'xml') {
    header('Content-Type: application/xml');
    echo $xmlString;
} else {
    header('Content-Type: text/html; charset=utf-8');
    $xslt = new XSLTProcessor();
    $xsl = DOMDocument::load(__DIR__ . '/report.xsl');
    $xslt->importStyleSheet($xsl);
    echo $xslt->transformToXML(DOMDocument::loadXML($xmlString));
}
?>