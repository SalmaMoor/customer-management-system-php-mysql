CREATE TABLE IF NOT EXISTS Customers (
  CustomerID INT AUTO_INCREMENT PRIMARY KEY,
  Name VARCHAR(100) NOT NULL,
  Email VARCHAR(100) NOT NULL,
  PhoneNumber VARCHAR(20) NOT NULL,
  Address VARCHAR(255) NOT NULL,
  RegistrationDate DATE NOT NULL,
  CustomerType ENUM('Individual','Corporate') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Products (
  ProductID INT AUTO_INCREMENT PRIMARY KEY,
  Name VARCHAR(100) NOT NULL,
  Description TEXT NOT NULL,
  Price DECIMAL(10,2) NOT NULL,
  StockQuantity INT NOT NULL,
  CategoryID INT NULL,
  CHECK (Price >= 0), CHECK (StockQuantity >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS SalesOrders (
  OrderID INT AUTO_INCREMENT PRIMARY KEY,
  CustomerID INT NOT NULL,
  OrderDate DATE NOT NULL,
  TotalAmount DECIMAL(10,2) NOT NULL,
  PaymentStatus ENUM('Pending','Paid') NOT NULL DEFAULT 'Pending',
  DeliveryStatus ENUM('Pending','Delivered') NOT NULL DEFAULT 'Pending',
  FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS OrderDetails (
  OrderID INT NOT NULL,
  ProductID INT NOT NULL,
  Quantity INT NOT NULL,
  Price DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (OrderID, ProductID),
  FOREIGN KEY (OrderID) REFERENCES SalesOrders(OrderID),
  FOREIGN KEY (ProductID) REFERENCES Products(ProductID),
  CHECK (Quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CustomerInteractions (
  InteractionID INT AUTO_INCREMENT PRIMARY KEY,
  CustomerID INT NOT NULL,
  InteractionDate DATETIME NOT NULL,
  Mode ENUM('Email','Phone','In-Person') NOT NULL,
  Description TEXT NOT NULL,
  FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ServiceRequests (
  RequestID INT AUTO_INCREMENT PRIMARY KEY,
  CustomerID INT NOT NULL,
  ProductID INT NULL,
  IssueDescription TEXT NOT NULL,
  RequestDate DATE NOT NULL,
  ResolutionDate DATE NULL,
  Status ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
  FOREIGN KEY (CustomerID) REFERENCES Customers(CustomerID),
  FOREIGN KEY (ProductID) REFERENCES Products(ProductID)
) ENGINE=InnoDB;
