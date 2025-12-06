<?php
// MongoShim.php - A Polyfill to make MySQL look like MongoDB

namespace MongoDB;

use PDO;
use Exception;

class Client {
    private $pdo;

    public function __construct($uri = 'mongodb://localhost:27017') {
        // Ignore the URI, connect to local MySQL
        // ASSUMPTION: strictly local dev environment as implied by user context
        $host = '127.0.0.1';
        $db   = 'petshop_db'; // We will auto-create this if needed in setup, but here we assume it exists or we connect to sys
        $user = 'root';
        $pass = '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;charset=$charset";
            $this->pdo = new PDO($dsn, $user, $pass);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Auto-setup logic: Try to use DB, if fails, create it.
            try {
                $this->pdo->exec("USE `$db`");
            } catch (\PDOException $e) {
                // Database likely doesn't exist, create it
                $this->pdo->exec("CREATE DATABASE IF NOT EXISTS `$db`");
                $this->pdo->exec("USE `$db`");
            }

            // Ensure tables exist
            $this->ensureSchema();
            
        } catch (\PDOException $e) {
            throw new Exception("Shim Connection Failed: " . $e->getMessage());
        }
    }

    private function ensureSchema() {
        // PRODUCTS
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS `products` (
            `_id` CHAR(24) NOT NULL,
            `data` JSON,
            PRIMARY KEY (`_id`)
        )");

        // USERS
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
            `_id` CHAR(24) NOT NULL,
            `data` JSON,
            PRIMARY KEY (`_id`)
        )");

        // ORDERS
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
            `_id` CHAR(24) NOT NULL,
            `data` JSON,
            PRIMARY KEY (`_id`)
        )");
        
        // Seed if empty (Optional, but good for demo)
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM `products`");
        if ($stmt->fetchColumn() == 0) {
            $sampleProducts = [
                [
                    '_id' => '656e12341234123412341234', 
                    'name' => 'Premium Dog Food', 
                    'category' => 'Dogs', 
                    'type' => 'Food', 
                    'brand' => 'Royal Canin', 
                    'price' => 50, 
                    'image' => 'dog_food.jpg' 
                ],
                [
                    '_id' => '656e56785678567856785678', 
                    'name' => 'Cat Toy Mouse', 
                    'category' => 'Cats', 
                    'type' => 'Toys', 
                    'brand' => 'ToyMasters', 
                    'price' => 5, 
                    'image' => 'mouse.jpg' 
                ]
            ];
            $insert = $this->pdo->prepare("INSERT INTO `products` (`_id`, `data`) VALUES (:oid, :data)");
            foreach ($sampleProducts as $p) {
                $insert->execute([':oid' => $p['_id'], ':data' => json_encode($p)]);
            }
        }
    }

    public function selectDatabase($name) {
        return new Database($this->pdo, $name);
    }
    
    public function __get($name) {
        return $this->selectDatabase($name);
    }
}

class Database {
    private $pdo;
    private $name;

    public function __construct($pdo, $name) {
        $this->pdo = $pdo;
        $this->name = $name;
    }

    public function selectCollection($name) {
        return new Collection($this->pdo, $name);
    }

    public function __get($name) {
        return $this->selectCollection($name);
    }
}

class Collection {
    private $pdo;
    private $table;

    public function __construct($pdo, $table) {
        $this->pdo = $pdo;
        $this->table = $table;
    }

    public function insertOne($document) {
        // Convert any objects to arrays or strings for JSON storage
        $docToStore = $this->preprocessDocument($document);
        
        // We will store the entire document as a JSON column called 'data'
        // AND we will extract specific columns if the table has them (hybrid approach)
        // For simplicity, let's assume a table structure: id (INT AUTO), _id (CHAR(24)), data (JSON)
        
        if (!isset($docToStore['_id'])) {
            $docToStore['_id'] = (string) new \MongoDB\BSON\ObjectId();
        } else {
             $docToStore['_id'] = (string) $docToStore['_id'];
        }

        $jsonData = json_encode($docToStore);
        $oid = $docToStore['_id'];

        $stmt = $this->pdo->prepare("INSERT INTO `{$this->table}` (`_id`, `data`) VALUES (:oid, :data)");
        $stmt->execute([':oid' => $oid, ':data' => $jsonData]);

        return new InsertOneResult($oid);
    }

    public function findOne($filter = [], $options = []) {
        $where = $this->buildWhereClause($filter); // Returns array($sql_fragment, $params)
        
        $sql = "SELECT * FROM `{$this->table}` {$where[0]} LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($where[1]);
        $row = $stmt->fetch();

        if ($row) {
            return $this->postprocessDocument(json_decode($row['data'], true));
        }
        return null;
    }

    public function find($filter = [], $options = []) {
        $where = $this->buildWhereClause($filter);
        
        $sql = "SELECT * FROM `{$this->table}` {$where[0]}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($where[1]);
        $rows = $stmt->fetchAll();

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->postprocessDocument(json_decode($row['data'], true));
        }
        return new Cursor($results);
    }

    public function distinct($fieldName, $filter = []) {
        // MySQL 5.7+ supports JSON extraction
        // SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(data, '$.fieldName')) ...
        
        $where = $this->buildWhereClause($filter);
        
        $fieldPath = "$." . $fieldName;
        $sql = "SELECT DISTINCT JSON_UNQUOTE(JSON_EXTRACT(data, ?)) as val FROM `{$this->table}` {$where[0]}";
        
        // push field path to front of params
        $params = array_merge([$fieldPath], $where[1]);
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private function buildWhereClause($filter) {
        if (empty($filter)) {
            return ["", []];
        }

        $clauses = [];
        $params = [];

        foreach ($filter as $key => $value) {
            if ($key === '_id') {
                $clauses[] = "`_id` = ?";
                $params[] = (string)$value;
            } else {
                // Check for operators
                if (is_array($value) && isset($value['$regex'])) {
                    // Regex implementation for MySQL
                    // options 'i' means case insensitive. MySQL LIKE is case insensitive by default for some collations, 
                    // but REGEXP is binary usually unless handled.
                    // For simplicity, we map simple regex to LIKE if possible or use REGEXP
                    // This is a basic implementation.
                    $clauses[] = "JSON_UNQUOTE(JSON_EXTRACT(data, ?)) REGEXP ?";
                    $params[] = "$." . $key;
                    $params[] = $value['$regex']; 
                } else {
                    $clauses[] = "JSON_UNQUOTE(JSON_EXTRACT(data, ?)) = ?";
                    $params[] = "$." . $key;
                    // Handle numbers/bools strictly in JSON? 
                    // For now, treat everything as string comparison which is safer for loose types
                    $params[] = (string)$value;
                }
            }
        }

        return ["WHERE " . implode(' AND ', $clauses), $params];
    }
    
    // Convert BSON objects to printable standard types before JSON encoding
    private function preprocessDocument($doc) {
        foreach ($doc as $k => $v) {
            if ($v instanceof \MongoDB\BSON\ObjectId) {
                $doc[$k] = (string)$v;
            } elseif ($v instanceof \MongoDB\BSON\UTCDateTime) {
                $doc[$k] = $v->toDateTime()->format('c'); // ISO8601
            } elseif (is_array($v)) {
                $doc[$k] = $this->preprocessDocument($v);
            }
        }
        return $doc;
    }

    // Convert stored JSON back to objects if needed (like ObjectId?)
    // Actually the app expects strings mostly for IDs in the API responses shown in products.php
    // The only thing is line 34 in products.php: new MongoDB\BSON\ObjectId($id)
    private function postprocessDocument($doc) {
        // We leave them as strings/arrays as json_decode gave them.
        // The original driver returns BSONDocument (ArrayObject), but array works for 99% logic
        // We might need to cast _id back to ObjectId object IF the code calls methods on it
        // valid code: $doc['_id'] = (string)$doc['_id']; (products.php line 56)
        // If $doc['_id'] is already a string, (string)"str" is "str". Safe.
        return $doc;
    }
}

class InsertOneResult {
    private $oid;
    public function __construct($oid) { $this->oid = $oid; }
    public function getInsertedId() { return new \MongoDB\BSON\ObjectId($this->oid); }
}

class Cursor implements \IteratorAggregate {
    private $documents;
    public function __construct($documents) { $this->documents = $documents; }
    public function getIterator() { return new \ArrayIterator($this->documents); }
}

namespace MongoDB\BSON;

class ObjectId {
    private $oid;
    public function __construct($oid = null) {
        if ($oid) {
            if (!preg_match('/^[a-f\d]{24}$/i', $oid)) {
                 throw new \Exception("Invalid ObjectId string");
            }
            $this->oid = $oid;
        } else {
            // Generate pseudo-random object ID
            $this->oid = bin2hex(random_bytes(12));
        }
    }
    public function __toString() { return $this->oid; }
    public function jsonSerialize() { return ['$oid' => $this->oid]; }
}

class UTCDateTime {
    private $ms;
    public function __construct($ms = null) {
        if ($ms === null) $this->ms = round(microtime(true) * 1000);
        else $this->ms = $ms;
    }
    public function toDateTime() {
        $dt = new \DateTime();
        $dt->setTimestamp($this->ms / 1000);
        return $dt;
    }
}
?>
