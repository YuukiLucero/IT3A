
-- Table #1 customer table
CREATE TABLE IF NOT EXISTS customers (

    -- Primary key for the customers table
    customer_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Customer name
    customer_first_name VARCHAR(50) NOT NULL,
    customer_last_name VARCHAR(50) NOT NULL,

    -- Customer contact information
    customer_contact VARCHAR(20) NOT NULL,
    customer_address VARCHAR(255) NOT NULL,

    -- Customer created at timestamp
    customer_created_at TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- TABLE #2: COFFINS TABLE
CREATE TABLE IF NOT EXISTS coffins (

    -- Primary key for the coffins table
    coffin_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Coffin details
    coffin_type VARCHAR(50) NOT NULL,
    coffin_material VARCHAR(50) NOT NULL,
    coffin_size VARCHAR(30) NOT NULL,
    coffin_color VARCHAR(30) NOT NULL,
    coffin_price DECIMAL(10,2) NOT NULL,

    -- Coffin created at timestamp
    coffin_created_at TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- TABLE #3: CUSTOMIZATIONS TABLE
CREATE TABLE IF NOT EXISTS customizations (

    -- Primary key for the customizations table
    customization_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key reference
    coffin_id INT NOT NULL,

    -- Coffin customization details
    customization_material VARCHAR(100) NULL,
    customization_size VARCHAR(50) NULL,
    customization_color VARCHAR(50) NULL,
    customization_design VARCHAR(100) NOT NULL,
    customization_interior VARCHAR(50) NOT NULL,
    customization_handle VARCHAR(50) NOT NULL,
    customization_engraving VARCHAR(100),

    -- Customer's additional customization suggestion
    customization_message TEXT NULL,

    -- Customization created at timestamp
    customization_created_at TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP,

    -- Customization table constraints and foreign key
    CONSTRAINT fk_customization_coffin
        FOREIGN KEY (coffin_id)
        REFERENCES coffins(coffin_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- TABLE #4: ORDERS TABLE
CREATE TABLE IF NOT EXISTS orders (

    -- Primary key for the orders table
    order_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Foreign key references
    customer_id INT NOT NULL,
    customization_id INT NOT NULL,

    -- Order details
    order_date TIMESTAMP NOT NULL
    DEFAULT CURRENT_TIMESTAMP,

    -- Total is based only on the selected coffin plan
    order_total DECIMAL(10,2) NOT NULL,
    order_status VARCHAR(30) NOT NULL,

    -- Orders table constraints and foreign keys
    CONSTRAINT fk_order_customer
        FOREIGN KEY (customer_id)
        REFERENCES customers(customer_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_order_customization
        FOREIGN KEY (customization_id)
        REFERENCES customizations(customization_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;


-- INSERT STATEMENT: CUSTOMERS
INSERT INTO customers (
    customer_first_name,
    customer_last_name,
    customer_contact,
    customer_address
) VALUES
    ('Eron', 'Moquete', '09123456789', 'Manolo Fortich'),
    ('Kim', 'Lucero', '09234567890', 'Manolo Fortich'),
    ('Mark', 'Tudtud', '09345678901', 'Manolo Fortich');


-- INSERT STATEMENT: COFFINS
INSERT INTO coffins (
    coffin_type,
    coffin_material,
    coffin_size,
    coffin_color,
    coffin_price
) VALUES
    ('Traditional', 'Mahogany', 'Standard', 'Brown', 15000.00),
    ('Premium', 'Narra', 'Large', 'Dark Brown', 25000.00),
    ('Modern', 'Steel', 'Standard', 'Silver', 30000.00);


-- INSERT STATEMENT: CUSTOMIZATIONS
INSERT INTO customizations (
    coffin_id,
    customization_material,
    customization_size,
    customization_color,
    customization_design,
    customization_interior,
    customization_handle,
    customization_engraving,
    customization_message
) VALUES
    (1, 'Mahogany', 'M', 'Brown', 'Simple Design', 'White Interior', 'Gold', 'In Loving Memory',
     'I want a simple and elegant coffin with a white interior.'),

    (2, 'Narra', 'L', 'Dark Brown', 'Elegant Design', 'Cream Interior', 'Silver', 'Forever Remembered',
     'I prefer an elegant design with a cream interior and silver handles.'),

    (3, 'Steel', 'M', 'Silver', 'Modern Design', 'Blue Interior', 'Silver', 'Rest in Peace',
     'I want a modern coffin with a clean and simple appearance.');


-- INSERT STATEMENT: ORDERS
INSERT INTO orders (
    customer_id,
    customization_id,
    order_total,
    order_status
) VALUES
    (1, 1, 15000.00, 'Completed'),
    (2, 2, 25000.00, 'Pending'),
    (3, 3, 30000.00, 'Processing');
