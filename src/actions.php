<?php
declare(strict_types=1);

function field(string $key, int $max = 255): string {
    $value = trim((string)($_POST[$key] ?? ''));
    if ($value === '' || strlen($value) > $max) {
        throw new InvalidArgumentException("Invalid field: {$key}");
    }
    return $value;
}

function choice(string $key, array $allowed): string {
    $value = field($key);
    if (!in_array($value, $allowed, true)) throw new InvalidArgumentException("Invalid {$key}.");
    return $value;
}

function positiveId(string $key): int {
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < 1) throw new InvalidArgumentException("Invalid {$key}.");
    return $value;
}

function executeSql(PDO $db, string $sql, array $params = []): PDOStatement {
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function handleAction(PDO $db): string {
    $action = field('action');
    switch ($action) {
        case 'save_customer':
            $name = field('name', 100);
            $email = field('email', 100);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Invalid email.');
            $values = [$name, $email, field('phone', 20), field('address'), choice('type', ['Individual','Corporate'])];
            if (!empty($_POST['id'])) {
                $values[] = positiveId('id');
                executeSql($db, 'UPDATE Customers SET Name=?,Email=?,PhoneNumber=?,Address=?,CustomerType=? WHERE CustomerID=?', $values);
            } else {
                executeSql($db, 'INSERT INTO Customers (Name,Email,PhoneNumber,Address,CustomerType,RegistrationDate) VALUES (?,?,?,?,?,CURRENT_DATE)', $values);
            }
            return 'customers';
        case 'delete_customer':
            executeSql($db, 'DELETE FROM Customers WHERE CustomerID=?', [positiveId('id')]);
            return 'customers';
        case 'save_product':
            $price = field('price', 12);
            if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $price)) throw new InvalidArgumentException('Invalid price.');
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
            if ($stock === false || $stock < 0 || $stock > 100000000) throw new InvalidArgumentException('Invalid stock.');
            $values = [field('name', 100), field('description', 2000), $price, $stock];
            if (!empty($_POST['id'])) {
                $values[] = positiveId('id');
                executeSql($db, 'UPDATE Products SET Name=?,Description=?,Price=?,StockQuantity=? WHERE ProductID=?', $values);
            } else {
                executeSql($db, 'INSERT INTO Products (Name,Description,Price,StockQuantity) VALUES (?,?,?,?)', $values);
            }
            return 'products';
        case 'delete_product':
            executeSql($db, 'DELETE FROM Products WHERE ProductID=?', [positiveId('id')]);
            return 'products';
        case 'create_order':
            $customer = positiveId('customer_id');
            $product = positiveId('product_id');
            $quantity = positiveId('quantity');
            $db->beginTransaction();
            try {
                $row = executeSql($db, 'SELECT Price, StockQuantity FROM Products WHERE ProductID=? FOR UPDATE', [$product])->fetch();
                if (!$row || $row['StockQuantity'] < $quantity) throw new InvalidArgumentException('Product unavailable or insufficient stock.');
                // Calculate monetary values in SQL using DECIMAL.
                executeSql($db, 'INSERT INTO SalesOrders (CustomerID,OrderDate,TotalAmount) SELECT ?,CURRENT_DATE,Price * ? FROM Products WHERE ProductID=?', [$customer,$quantity,$product]);
                $order = $db->lastInsertId();
                executeSql($db, 'INSERT INTO OrderDetails (OrderID,ProductID,Quantity,Price) SELECT ?,ProductID,?,Price FROM Products WHERE ProductID=?', [$order,$quantity,$product]);
                executeSql($db, 'UPDATE Products SET StockQuantity=StockQuantity-? WHERE ProductID=?', [$quantity,$product]);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            return 'orders';
        case 'update_order':
            executeSql($db, 'UPDATE SalesOrders SET PaymentStatus=?,DeliveryStatus=? WHERE OrderID=?',
                [choice('payment',['Pending','Paid']),choice('delivery',['Pending','Delivered']),positiveId('id')]);
            return 'orders';
        case 'cancel_order':
            $id = positiveId('id');
            $db->beginTransaction();
            try {
                $order = executeSql($db, 'SELECT OrderID,DeliveryStatus FROM SalesOrders WHERE OrderID=? FOR UPDATE', [$id])->fetch();
                if (!$order || $order['DeliveryStatus'] === 'Delivered') throw new InvalidArgumentException('Order missing or already delivered.');
                $items = executeSql($db, 'SELECT ProductID,Quantity FROM OrderDetails WHERE OrderID=?', [$id])->fetchAll();
                foreach ($items as $item) executeSql($db, 'UPDATE Products SET StockQuantity=StockQuantity+? WHERE ProductID=?', [$item['Quantity'],$item['ProductID']]);
                executeSql($db, 'DELETE FROM OrderDetails WHERE OrderID=?', [$id]);
                executeSql($db, 'DELETE FROM SalesOrders WHERE OrderID=?', [$id]);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            return 'orders';
        case 'create_service':
            $product = empty($_POST['product_id']) ? null : positiveId('product_id');
            executeSql($db, 'INSERT INTO ServiceRequests (CustomerID,ProductID,IssueDescription,RequestDate,Status) VALUES (?,?,?,CURRENT_DATE,?)',
                [positiveId('customer_id'),$product,field('issue', 4000),'Open']);
            return 'services';
        case 'update_service':
            $status = choice('status',['Open','Closed']);
            executeSql($db, 'UPDATE ServiceRequests SET Status=?,ResolutionDate=IF(? = \'Closed\',CURRENT_DATE,NULL) WHERE RequestID=?',
                [$status,$status,positiveId('id')]);
            return 'services';
        case 'create_interaction':
            executeSql($db, 'INSERT INTO CustomerInteractions (CustomerID,InteractionDate,Mode,Description) VALUES (?,NOW(),?,?)',
                [positiveId('customer_id'),choice('mode',['Email','Phone','In-Person']),field('description',4000)]);
            return 'interactions';
        default:
            throw new InvalidArgumentException('Unknown action.');
    }
}
