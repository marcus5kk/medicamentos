# Overview

This is a complete web-based medication reminder system designed to help users manage their medications and receive automated reminders. The system features user registration, medication management with inventory tracking, and optional WhatsApp integration for automatic reminders. It includes both user-facing functionality and an administrative panel for system oversight.

# User Preferences

Preferred communication style: Simple, everyday language.

# System Architecture

## Frontend Architecture
- **Technology Stack**: Traditional server-side rendered PHP with HTML5, CSS3, and vanilla JavaScript
- **Design Pattern**: Multi-page application with separate PHP files for each major function
- **Styling**: Custom CSS with responsive design using modern CSS features like flexbox and grid
- **User Interface**: Clean, medical-themed interface optimized for ease of use by patients

## Backend Architecture
- **Primary Language**: PHP 8.2+ with procedural and object-oriented programming patterns
- **Database Abstraction**: Dual compatibility layer supporting both PostgreSQL (primary) and MySQL
- **Authentication**: Simple session-based authentication with password hashing
- **File Structure**: Modular approach with separate files for each major functionality (login, registration, medication management)

## Data Storage Architecture
- **Primary Database**: PostgreSQL 12+ for production environments
- **Secondary Support**: MySQL 8.0+ for alternative deployments
- **Schema Design**: Normalized structure with tables for users, medications, schedules, inventory tracking, and message history
- **Data Persistence**: Session storage for user authentication state

## Authentication and Authorization
- **User Authentication**: Traditional username/password with PHP sessions
- **Admin Access**: Fixed credentials system (admin/admin) for administrative functions
- **Password Security**: Hashed password storage for user accounts
- **Session Management**: PHP native session handling

## Notification System Architecture
- **WhatsApp Integration**: Optional Node.js service using whatsapp-web.js library
- **Message Scheduling**: Time-based reminder system integrated with medication schedules
- **Browser Notifications**: HTML5 notification API for in-browser alerts
- **Inventory Alerts**: Automatic low-stock notifications

# External Dependencies

## Database Systems
- **PostgreSQL**: Primary database system (version 12+) - CONFIGURED ✅
- **MySQL**: Alternative database option (version 8.0+)

## Node.js WhatsApp Integration
- **whatsapp-web.js**: Library for WhatsApp Web automation - INSTALLED ✅
- **qrcode-terminal**: QR code generation for WhatsApp authentication - INSTALLED ✅
- **puppeteer**: Browser automation engine (optional dependency)

## Web Server Requirements
- **PHP Runtime**: Version 8.1 or higher - ACTIVE ✅
- **Web Server**: Apache or Nginx for serving PHP applications - PHP BUILT-IN SERVER ✅
- **Node.js**: Version 16+ for optional WhatsApp functionality - AVAILABLE ✅

## Frontend Dependencies
- **No External Frameworks**: Uses vanilla JavaScript and CSS
- **Browser APIs**: HTML5 Notification API for user alerts
- **Responsive Design**: CSS Grid and Flexbox for layout

## Third-Party Services
- **WhatsApp Web**: For automated message delivery (no paid APIs required)
- **Local Authentication**: No external authentication services used
- **Self-Contained**: No external APIs or cloud services required for core functionality

# Recent Changes

## September 10, 2025 - Replit Import Setup Complete
- ✅ Created PostgreSQL database with complete schema (PostgreSQL-compatible)
- ✅ Configured PHP server for Replit environment (port 5000)
- ✅ Updated config.php to use Replit environment variables
- ✅ Added cache control headers for development
- ✅ Set up deployment configuration for autoscale
- ✅ Verified application functionality with login system
- ✅ Default admin credentials: admin/password
- ✅ Updated database.sql for PostgreSQL compatibility
- ✅ WhatsApp integration ready (requires manual QR scan)

# Current Configuration

## Database
- **Type**: PostgreSQL
- **Connection**: Automatic via environment variables
- **Default User**: admin/password
- **Tables**: users, medications, schedules, message history, stock control

## Server Setup
- **Frontend**: PHP built-in server on port 5000
- **Backend**: Same PHP server handling all requests
- **WhatsApp**: Optional Node.js service (separate process)
- **Deployment**: Configured for autoscale deployment

## Quick Start
1. Access the application at the preview URL
2. Login with admin/password or register a new user
3. Start adding medications and schedules
4. Optionally run `npm start` for WhatsApp integration