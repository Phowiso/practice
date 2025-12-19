<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:template match="/OverdueReport">
<html>
<head>
    <title>Отчёт по просроченным книгам</title>
    <style>
        body {font-family: Arial, sans-serif; margin: 40px;}
        table {border-collapse: collapse; width: 100%;}
        th, td {border: 1px solid #ccc; padding: 10px; text-align: left;}
        th {background: #f0f0f0;}
    </style>
</head>
<body>
    <h1>Просроченные книги (на <xsl:value-of select="generated"/>)</h1>
    <table>
        <tr><th>Название</th><th>Автор</th><th>Инв. №</th><th>Чит. билет</th><th>Дата выдачи</th><th>Дней просрочки</th></tr>
        <xsl:for-each select="Loans/Loan">
        <tr>
            <td><xsl:value-of select="title"/></td>
            <td><xsl:value-of select="author"/></td>
            <td><xsl:value-of select="inventory_number"/></td>
            <td><xsl:value-of select="reader_card"/></td>
            <td><xsl:value-of select="date_taken"/></td>
            <td><xsl:value-of select="days_overdue"/></td>
        </tr>
        </xsl:for-each>
    </table>
    <p>Если таблица пуста — просрочек нет.</p>
</body>
</html>
</xsl:template>
</xsl:stylesheet>