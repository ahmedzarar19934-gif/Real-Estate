CREATE DATABASE IF NOT EXISTS real_estate_management CHARACTER SET utf8mb4;
USE real_estate_management;

CREATE TABLE admins (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE properties (
  property_id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  location VARCHAR(100) NOT NULL,
  address VARCHAR(200),
  property_type ENUM('house','apartment','plot','commercial') NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  status ENUM('available','sold','rented') DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (admin_id) REFERENCES admins(admin_id)
);

CREATE TABLE property_images (
  image_id INT AUTO_INCREMENT PRIMARY KEY,
  property_id INT NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (property_id) REFERENCES properties(property_id) ON DELETE CASCADE
);

CREATE TABLE enquiries (
  enquiry_id INT AUTO_INCREMENT PRIMARY KEY,
  property_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100),
  phone VARCHAR(20),
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (property_id) REFERENCES properties(property_id) ON DELETE CASCADE
);

-- Demo admin: admin@test.com / admin123 (change it before final submission)
INSERT INTO admins (full_name, email, password_hash) VALUES ('Admin', 'admin@test.com', '$2y$10$ZD1ADzyrglZFvMpXgEQUVeJ4jCO8LKS4jpg4jHBnDvlXYmBnqcGAa');

INSERT INTO properties (admin_id, title, description, location, address, property_type, price, status) VALUES
(1,'Modern 5 Marla House','Newly built home with 3 bedrooms, attached bathrooms, a car porch and a private lawn. Markets and schools are nearby.','Islamabad','Street 12, Sector F-11/2, Islamabad','house',24500000,'available'),
(1,'2 Bed Apartment, Bahria','Bright third-floor apartment with an elevator and 24/7 security.','Rawalpindi','Bahria Town Phase 4, Rawalpindi','apartment',9800000,'available'),
(1,'10 Marla Corner Plot','Corner plot on a wide road with all utilities available.','Lahore','DHA Phase 6, Lahore','plot',15200000,'available'),
(1,'Ground Floor Shop, Blue Area','Shop on the main road with high footfall and parking available.','Islamabad','Jinnah Avenue, Blue Area, Islamabad','commercial',48000000,'available'),
(1,'1 Kanal House with Lawn','5 bedrooms, drawing and dining rooms, a servant quarter and a large lawn.','Lahore','Block L, Gulberg III, Lahore','house',68000000,'sold'),
(1,'Studio Apartment, F-11','A great studio for a small family or as an investment.','Islamabad','F-11 Markaz, Islamabad','apartment',7200000,'available');

INSERT INTO property_images (property_id, image_path) VALUES
(1,'images/p1-1.jpg'),(1,'images/p1-2.jpg'),(1,'images/p1-3.jpg'),
(2,'images/p2-1.jpg'),(2,'images/p2-2.jpg'),(2,'images/p2-3.jpg'),
(3,'images/p3-1.jpg'),(3,'images/p3-2.jpg'),(3,'images/p3-3.jpg'),
(4,'images/p4-1.jpg'),(4,'images/p4-2.jpg'),(4,'images/p4-3.jpg'),
(5,'images/p5-1.jpg'),(5,'images/p5-2.jpg'),(5,'images/p5-3.jpg'),
(6,'images/p6-1.jpg'),(6,'images/p6-2.jpg'),(6,'images/p6-3.jpg');

INSERT INTO enquiries (property_id, name, email, phone, message) VALUES
(1,'Ali Raza','ali@mail.com','0300-1234567','Is the price negotiable?'),
(2,'Sara Khan','','0321-7654321','When can I come for a viewing?');
