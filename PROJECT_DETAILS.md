# PEtShop - Project Documentation

## Project Mission and Vision
The **PEtShop** project was conceived as a comprehensive digital solution for pet owners and animal enthusiasts. The primary motivation behind its development was to bridge the gap between pet care services and retail by providing a unified platform. In an era where convenience is paramount, PEtShop serves as a one-stop-shop that not only sells high-quality pet products but also facilitates access to veterinary consultations and professional care advice.

The project aim is to simplify the lives of pet owners by organizing product categories based on animal types, brands, and specific needs, ensuring that every pet receives the specialized attention it deserves.

## Core Purpose
The fundamental purpose of this application is to simulate a real-world eCommerce environment tailored specifically for the pet industry. Key objectives include:
- **Accessibility**: Providing a 24/7 accessible platform for pet necessities.
- **Administrative Control**: Enabling shop owners to manage inventory, users, and orders through a secure dashboard.
- **User Engagement**: Offering a personalized experience through user accounts, order history, and saved profiles.
- **Service Integration**: Incorporating non-product services like veterinary assistance to enhance the value proposition.

## Tools and Technologies
The project leverages a robust stack of modern web technologies to ensure performance, scalability, and ease of maintenance.

### Frontend (The User Interface)
- **HTML5**: Used for structuring the semantic web pages, ensuring accessibility and SEO friendliness.
- **CSS3 (Custom)**: A tailor-made styling system located in `frontend/css/pet.css`. It employs modern CSS techniques such as Flexbox and Grid for responsive layouts that work seamlessly across desktops, tablets, and smartphones.
- **JavaScript (ES6+)**: Powers the dynamic behavior of the site. It handles asynchronous data fetching, DOM manipulation, and interactive elements like the shopping cart and search filters without requiring full page reloads.

### Backend (The Logic Layer)
- **PHP 8.x**: The core server-side language used to build the RESTful API endpoints. PHP handles request routing, business logic, and secure communication with the database.
- **RESTful API**: The backend is architected as a set of decoupled API endpoints (`backend/api/`), allowing the frontend to communicate via JSON. This separation of concerns improves maintainability.

### Database (Data Persistence)
- **MongoDB**: A NoSQL database is utilized for its flexibility in handling complex product attributes and user data. Unlike traditional relational databases, MongoDB allows for rapid iteration and a schema-less approach that suits the diverse nature of pet products.
- **MongoDB PHP Driver**: Used to establish a high-performance connection between the PHP backend and the database cluster.

### Dependency and Environment Management
- **Composer**: The industry-standard package manager for PHP, used to manage external libraries like the MongoDB client.
- **Built-in PHP Server**: Utilized during development to host the application locally with minimal overhead.

## Advanced Techniques and Implementation
- **Asynchronous Operations**: The application heavily utilizes the `fetch` API to communicate with the backend. This ensures a smooth, "App-like" feel where data updates happen in the background.
- **Centralized Database Bridge**: The `backend/config/db.php` file acts as a singleton-style connection manager, ensuring efficient resource usage across all API calls.
- **BSON/JSON Parsing**: Advanced techniques are used to convert MongoDB's BSON format into standard JSON for the frontend, including handling of ObjectIds and complex nested documents.
- **Modular JavaScript**: The logic is split into `pet.js` (for general site behavior) and `admin.js` (specifically for the administrative interface), keeping the codebase clean and organized.

## Featured Modules
- **Admin Dashboard**: A comprehensive suite for administrators to monitor the platform. It includes sub-modules for User Management, Product Inventory, and Order Fulfillment.
- **Shop & Discovery**: A sophisticated filtering system that allows users to drill down by animal type (Dogs, Cats, Fish, etc.), product category, and brand.
- **Secure Authentication**: A custom-built auth system (`auth.php`) that manages user sessions, registrations, and password security.
- **Cart & Checkout Workflow**: A persistence-focused shopping cart that guides users from product selection to a formalized checkout process.
- **Vet Consultation Portal**: A dedicated space for pet health services, distinguishing PEtShop from standard retail-only sites.

## Project Structure Overview
- **`/frontend`**: Contains all client-side assets including HTML templates, custom CSS, and logic-heavy JavaScript files.
- **`/backend`**: Houses the server-side logic, API controllers, and database configuration settings.
- **`/vendor`**: Managed by Composer, containing all third-party dependencies required for the backend to function.
- **`composer.json`**: Defines the project's metadata and required PHP packages.
- **Root Files**: Utility scripts like `seed_database.php` and `test_setup.php` are provided to help developers bootstrap the environment quickly.

---
*Documentation generated to provide a holistic view of the PEtShop ecosystem.*
