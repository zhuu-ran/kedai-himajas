<?php
$k = mysqli_connect("localhost", "root", "", "pemesanan_makanan");
if (!$k) {
    echo "CONNECT FAIL: " . mysqli_connect_error() . "\n";
    exit(1);
}
$queries = [
    "CREATE TABLE IF NOT EXISTS expense_categories (
      id INT(11) NOT NULL AUTO_INCREMENT,
      name VARCHAR(100) NOT NULL,
      PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
    "CREATE TABLE IF NOT EXISTS expenses (
      id INT(11) NOT NULL AUTO_INCREMENT,
      category_id INT(11) DEFAULT NULL,
      description VARCHAR(255) NOT NULL,
      amount INT(11) NOT NULL DEFAULT 0,
      expense_date DATE NOT NULL,
      created_by INT(11) DEFAULT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY category_id (category_id),
      KEY created_by (created_by),
      CONSTRAINT fk_expenses_category FOREIGN KEY (category_id) REFERENCES expense_categories(id) ON DELETE SET NULL ON UPDATE CASCADE,
      CONSTRAINT fk_expenses_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
];
foreach ($queries as $sql) {
    if (!mysqli_query($k, $sql)) {
        echo "ERROR: " . mysqli_error($k) . "\n";
        exit(1);
    }
}
$res = mysqli_query($k, "SELECT COUNT(*) AS cnt FROM expense_categories");
$row = mysqli_fetch_assoc($res);
if ($row && $row['cnt'] == 0) {
    mysqli_query($k, "INSERT INTO expense_categories (name) VALUES ('Bahan Baku'), ('Listrik'), ('Gaji'), ('Lainnya')");
}
echo "OK\n";
