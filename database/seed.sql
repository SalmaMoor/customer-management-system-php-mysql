-- Fictional sample data for a local demonstration.
INSERT INTO Customers (Name,Email,PhoneNumber,Address,RegistrationDate,CustomerType)
VALUES ('Example Customer','customer@example.com','0000000000','Demo address',CURRENT_DATE,'Individual'),
       ('Example Company','company@example.com','0000000001','Demo address',CURRENT_DATE,'Corporate');
INSERT INTO Products (Name,Description,Price,StockQuantity,CategoryID)
VALUES ('Demo Keyboard','USB keyboard',29.90,20,1),
       ('Demo Mouse','USB mouse',14.50,35,1);
