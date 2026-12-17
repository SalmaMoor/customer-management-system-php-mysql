<?php
declare(strict_types=1);
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Strict', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
require __DIR__.'/../src/database.php';
require __DIR__.'/../src/actions.php';
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$tabs = ['dashboard'=>'Dashboard','customers'=>'Customers','products'=>'Products',
         'orders'=>'Orders','services'=>'Service requests','interactions'=>'Interactions'];
$page = (string)($_GET['page'] ?? 'dashboard');
if (!isset($tabs[$page])) $page = 'dashboard';

try {
    $db = database();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
            throw new InvalidArgumentException('Invalid form token. Reload the page and try again.');
        }
        $target = handleAction($db);
        $_SESSION['message'] = 'Changes saved.';
        header('Location: ?page='.$target, true, 303);
        exit;
    }
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (PDOException $e) {
    $error = 'Database operation failed. Check references and database setup.';
} catch (Throwable $e) {
    $error = 'Application configuration error. Check the database setup.';
}

function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function startForm(string $action): void {
    echo '<form method="post" class="entry"><input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
    echo '<input type="hidden" name="action" value="'.h($action).'">';
}
function inputField(string $label, string $name, $value = '', string $type = 'text', array $options = []): void {
    echo '<label>'.h($label);
    if ($type === 'select') {
        echo '<select name="'.h($name).'">';
        foreach ($options as $key=>$text) {
            echo '<option value="'.h($key).'"'.((string)$key === (string)$value ? ' selected' : '').'>'.h($text).'</option>';
        }
        echo '</select>';
    } elseif ($type === 'textarea') {
        echo '<textarea name="'.h($name).'" required>'.h($value).'</textarea>';
    } else {
        echo '<input type="'.h($type).'" name="'.h($name).'" value="'.h($value).'" required>';
    }
    echo '</label>';
}
function finishForm(string $label): void { echo '<button type="submit">'.h($label).'</button></form>'; }
function hiddenField(string $name, $value): void {
    echo '<input type="hidden" name="'.h($name).'" value="'.h($value).'">';
}
function optionsFrom(array $rows, string $id, string $label): array {
    $result = [];
    foreach ($rows as $row) $result[$row[$id]] = $row[$label];
    return $result;
}
$message = $_SESSION['message'] ?? null;
unset($_SESSION['message']);
$rows = $customers = $products = $counts = [];
$edit = [];
if (isset($db)) {
    try {
        $customers = $db->query('SELECT CustomerID,Name FROM Customers ORDER BY Name')->fetchAll();
        $products = $db->query('SELECT ProductID,Name FROM Products ORDER BY Name')->fetchAll();
        $queries = [
            'customers'=>'SELECT * FROM Customers ORDER BY CustomerID DESC',
            'products'=>'SELECT * FROM Products ORDER BY ProductID DESC',
            'orders'=>'SELECT o.OrderID,c.Name AS Customer,o.OrderDate,o.TotalAmount,o.PaymentStatus,o.DeliveryStatus FROM SalesOrders o JOIN Customers c ON c.CustomerID=o.CustomerID ORDER BY o.OrderID DESC',
            'services'=>'SELECT s.RequestID,c.Name AS Customer,p.Name AS Product,s.IssueDescription,s.RequestDate,s.ResolutionDate,s.Status FROM ServiceRequests s JOIN Customers c ON c.CustomerID=s.CustomerID LEFT JOIN Products p ON p.ProductID=s.ProductID ORDER BY s.RequestID DESC',
            'interactions'=>'SELECT i.InteractionID,c.Name AS Customer,i.InteractionDate,i.Mode,i.Description FROM CustomerInteractions i JOIN Customers c ON c.CustomerID=i.CustomerID ORDER BY i.InteractionID DESC',
        ];
        if (isset($queries[$page])) $rows = $db->query($queries[$page])->fetchAll();
        if ($page === 'dashboard') {
            foreach (['Customers','Products','SalesOrders','ServiceRequests','CustomerInteractions'] as $table) {
                $counts[$table] = $db->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
            }
        }
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        if ($editId && $editId > 0 && in_array($page, ['customers','products'], true)) {
            $table = $page === 'customers' ? 'Customers' : 'Products';
            $id = $page === 'customers' ? 'CustomerID' : 'ProductID';
            $edit = executeSql($db, "SELECT * FROM {$table} WHERE {$id}=?", [$editId])->fetch() ?: [];
        }
    } catch (PDOException $e) {
        $error = 'Could not load data. Check that the schema has been initialized.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=h($tabs[$page])?> · Customer Management</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header><strong>Customer Management</strong><span>Local CRM demo</span></header>
<nav><?php foreach ($tabs as $key=>$label): ?>
<a class="<?=$page === $key ? 'active' : ''?>" href="?page=<?=h($key)?>"><?=h($label)?></a>
<?php endforeach; ?></nav>
<main>
<h1><?=h($tabs[$page])?></h1>
<?php if (!empty($error)): ?><p class="error"><?=h($error)?></p><?php endif; ?>
<?php if ($message): ?><p class="success"><?=h($message)?></p><?php endif; ?>
<?php if (isset($db) && empty($error)): ?>
<?php if ($page === 'dashboard'): ?>
<p>Current records in the local database.</p>
<div class="cards"><?php foreach ($counts as $label=>$count): ?>
<div class="card"><strong><?=h($count)?></strong><span><?=h($label)?></span></div>
<?php endforeach; ?></div>
<?php else:
$customerOptions = optionsFrom($customers, 'CustomerID', 'Name');
$productOptions = optionsFrom($products, 'ProductID', 'Name');
?>
<section>
<h2><?= $edit ? 'Edit record' : 'Add record' ?></h2>
<?php if ($page === 'customers'):
startForm('save_customer');
if ($edit) hiddenField('id',$edit['CustomerID']);
inputField('Name','name',$edit['Name'] ?? '');
inputField('Email','email',$edit['Email'] ?? '','email');
inputField('Phone','phone',$edit['PhoneNumber'] ?? '');
inputField('Address','address',$edit['Address'] ?? '');
inputField('Type','type',$edit['CustomerType'] ?? 'Individual','select',['Individual'=>'Individual','Corporate'=>'Corporate']);
finishForm('Save customer');
elseif ($page === 'products'):
startForm('save_product');
if ($edit) hiddenField('id',$edit['ProductID']);
inputField('Name','name',$edit['Name'] ?? '');
inputField('Description','description',$edit['Description'] ?? '','textarea');
inputField('Unit price','price',$edit['Price'] ?? '0.00');
inputField('Stock quantity','stock',$edit['StockQuantity'] ?? 0,'number');
finishForm('Save product');
elseif ($page === 'orders'):
startForm('create_order');
inputField('Customer','customer_id','','select',$customerOptions);
inputField('Product','product_id','','select',$productOptions);
inputField('Quantity','quantity',1,'number');
finishForm('Create order');
elseif ($page === 'services'):
startForm('create_service');
inputField('Customer','customer_id','','select',$customerOptions);
inputField('Product (optional)','product_id','','select',[''=>'None'] + $productOptions);
inputField('Issue','issue','','textarea');
finishForm('Add request');
elseif ($page === 'interactions'):
startForm('create_interaction');
inputField('Customer','customer_id','','select',$customerOptions);
inputField('Mode','mode','Email','select',['Email'=>'Email','Phone'=>'Phone','In-Person'=>'In person']);
inputField('Description','description','','textarea');
finishForm('Log interaction');
endif; ?>
<?php if ($edit): ?><a href="?page=<?=h($page)?>">Cancel editing</a><?php endif; ?>
</section>
<section><h2>Records</h2>
<?php if (!$rows): ?><p>No records yet.</p>
else: ?>
<div class="table"><table><thead><tr>
<?php foreach (array_keys($rows[0]) as $key): ?><th><?=h($key)?></th><?php endforeach; ?>
<?php if ($page !== 'interactions'): ?><th>Actions</th><?php endif; ?>
</tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr>
<?php foreach ($row as $value): ?><td><?=h($value)?></td><?php endforeach; ?>
<?php if ($page !== 'interactions'): ?><td class="actions">
<?php if ($page === 'customers' || $page === 'products'):
$id = $row[$page === 'customers' ? 'CustomerID' : 'ProductID']; ?>
<a href="?page=<?=h($page)?>&amp;edit=<?=h($id)?>">Edit</a>
<?php startForm($page === 'customers' ? 'delete_customer' : 'delete_product'); hiddenField('id',$id); finishForm('Delete'); ?>
<?php elseif ($page === 'orders'):
startForm('update_order'); hiddenField('id',$row['OrderID']);
inputField('Payment','payment',$row['PaymentStatus'],'select',['Pending'=>'Pending','Paid'=>'Paid']);
inputField('Delivery','delivery',$row['DeliveryStatus'],'select',['Pending'=>'Pending','Delivered'=>'Delivered']);
finishForm('Update');
if ($row['DeliveryStatus'] !== 'Delivered') { startForm('cancel_order'); hiddenField('id',$row['OrderID']); finishForm('Cancel order'); }
elseif ($page === 'services'):
startForm('update_service'); hiddenField('id',$row['RequestID']);
inputField('Status','status',$row['Status'],'select',['Open'=>'Open','Closed'=>'Closed']); finishForm('Update');
endif; ?>
</td><?php endif; ?></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
<?php endif; endif; ?>
</main>
<footer>Course project · Local demonstration</footer>
</body></html>
