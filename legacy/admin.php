<?php
$client = new SoapClient(__DIR__ . '/library.wsdl', ['trace' => true]);

echo "<pre>";
var_dump($client->getBookByInventory('LIB-001'));
var_dump($client->searchBooksByAuthor('Булгаков'));
echo "</pre>";
?>