# Clinical Analytics Dashboard
A real-time, API-driven healthcare dashboard built with Laravel, PostgreSQL, and Chart.js.

## Overview
The Clinical Analytics Dashboard is designed to provide hospital administrators and ER chiefs with immediate, actionable insights into patient flow, wait times, and triage acuity. It features a robust backend API that continuously serves vital clinical metrics to a modern, dynamic frontend interface.

This project was built to demonstrate proficiency in:
- **Full-Stack Development:** Integrating a PHP/Laravel backend with a vanilla JS/HTML/CSS frontend.
- **Data Engineering:** Managing thousands of synthetic patient records in PostgreSQL, complete with an End-to-End CSV Simulation Pipeline.
- **RESTful API Design:** Crafting endpoints that serve aggregated KPIs, charting data arrays, and paginated detail views.
- **UI/UX Design:** Implementing a dark-themed, glassmorphic layout using modern CSS Grid and Flexbox techniques, heavily reliant on Chart.js for data visualization.

## Key Features
1. **Real-time KPI Tracking:** Instantly view Total ER Volume, Average Wait Times, and Hospital Admission Rates.
2. **Dynamic Charting:** Interactive Doughnut charts for Acuity Breakdowns and Bar charts for Wait Time tracking.
3. **Advanced Detail View:** A fully paginated data table containing every patient record. Includes server-side search by specific columns (Encounter ID, Status, Age) and forward/reverse sorting capabilities.
4. **End-to-End Data Pipeline Simulation:**
    - **Generate Mock CSV:** Instantly generate 500 lines of highly realistic synthetic ER encounter data.
    - **Upload CSV (Robust Parser):** Manually upload a `.csv` file. The Laravel backend features enterprise-grade validation: throwing HTTP 422 errors for malformed headers, gracefully skipping empty rows, and inserting valid rows while ignoring duplicates.
    - **Clear Dashboard:** Wipes the database clean with a single click to simulate fresh deployments.

## Technology Stack
- **Backend:** PHP 8, Laravel Framework
- **Database:** PostgreSQL
- **Frontend:** HTML5, CSS3 (Vanilla), JavaScript (ES6+), Chart.js
- **Environment:** Node.js (for asset management if needed), Composer

## Installation & Setup

### Prerequisites
- PHP >= 8.1
- Composer
- PostgreSQL
- PDO/pgsql PHP Extensions enabled

### Steps
1. **Clone the repository:**
   ```bash
   git clone <repository-url>
   cd clinical-analytics-dashboard/dashboard-api
   ```

2. **Install Composer Dependencies:**
   ```bash
   composer install
   ```

3. **Configure Environment:**
   Copy the `.env.example` file and configure your database settings.
   ```bash
   cp .env.example .env
   ```
   Update the `.env` file with your PostgreSQL credentials:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=clinical_dashboard
   DB_USERNAME=postgres
   DB_PASSWORD=your_password
   ```

4. **Run Migrations & Seed the Database:**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Start the Laravel Development Server:**
   ```bash
   php artisan serve
   ```

6. **Access the Dashboard:**
   Open your browser and navigate to the statically served frontend GUI:
   `http://localhost:8000/dashboard/index.html`

## Usage Guide
1. **ER Dashboard Tab:** View high-level metrics. Use the green "Generate Mock CSV" button to download synthetic data. Use "Clear Dashboard" to zero out all charts. Use "Upload CSV" to parse the mock data back into the system.
2. **Detail View Tab:** Dive into the granular data. Use the explicit "Search By Column" buttons to find specific Encounter IDs or filter by Status (e.g., "Admitted"). Click the dropdown to "Sort Reverse" by Arrival Time to see the most recent patients.

