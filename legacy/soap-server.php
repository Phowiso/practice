<?php
ini_set('soap.wsdl_cache_enabled', 0);

class LibrarySOAP {
    private $db;

    public function __construct() {
        $this->db = new PDO('sqlite:' . __DIR__ . '/db.sqlite');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function getBookByInventory($inventory_number) {
        $stmt = $this->db->prepare("SELECT * FROM physical_books WHERE inventory_number = ?");
        $stmt->execute([$inventory_number]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new SoapFault("Client", "Книга не найдена");
        return $this->rowToBook($row);
    }

    public function searchBooksByAuthor($author_name) {
        $stmt = $this->db->prepare("SELECT * FROM physical_books WHERE author LIKE ?");
        $stmt->execute(['%' . $author_name . '%']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([$this, 'rowToBook'], $rows);
    }

    public function registerLoan($inventory_number, $reader_card) {
        $this->db->beginTransaction();
        try {
            $book = $this->getBookInternal($inventory_number);
            if ($book->status !== 'available') throw new Exception("Книга уже выдана");

            $this->db->prepare("UPDATE physical_books SET status = 'borrowed' WHERE id = ?")->execute([$book->id]);
            $this->db->prepare("INSERT INTO physical_loans (book_id, reader_card, date_taken) VALUES (?, ?, DATE('now'))")
                ->execute([$book->id, $reader_card]);

            $this->db->commit();
            return ['success' => true, 'message' => 'Книга выдана'];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new SoapFault("Client", $e->getMessage());
        }
    }

    public function returnBook($inventory_number) {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT pb.id, pl.id AS loan_id FROM physical_books pb 
                JOIN physical_loans pl ON pb.id = pl.book_id 
                WHERE pb.inventory_number = ? AND pl.date_returned IS NULL");
            $stmt->execute([$inventory_number]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new Exception("Книга не на руках");

            $this->db->prepare("UPDATE physical_loans SET date_returned = DATE('now') WHERE id = ?")->execute([$row['loan_id']]);
            $this->db->prepare("UPDATE physical_books SET status = 'available' WHERE id = ?")->execute([$row['id']]);

            $this->db->commit();
            return ['success' => true, 'message' => 'Книга возвращена'];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw new SoapFault("Client", $e->getMessage());
        }
    }

    private function getBookInternal($inventory_number) {
        $stmt = $this->db->prepare("SELECT * FROM physical_books WHERE inventory_number = ?");
        $stmt->execute([$inventory_number]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new Exception("Книга не найдена");
        return $this->rowToBook($row);
    }

    private function rowToBook($row) {
        $book = new stdClass();
        $book->id = (int)$row['id'];
        $book->inventory_number = $row['inventory_number'];
        $book->title = $row['title'];
        $book->author = $row['author'];
        $book->year = $row['year'] ? (int)$row['year'] : null;
        $book->location = $row['location'];
        $book->status = $row['status'];
        return $book;
    }
}

$server = new SoapServer(__DIR__ . '/library.wsdl', ['uri' => 'urn:library']);
$server->setClass('LibrarySOAP');
$server->handle();
?>