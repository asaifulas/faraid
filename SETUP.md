# Faraid Calculator Setup

## Environment Configuration

1. Copy the example environment file:
   ```bash
   cp env.example .env
   ```

2. Edit `.env` file with your configuration:
   ```env
   PROJECT_ID=your-project-id
   LOCATION=us-central1
   GEMINI_MODEL=gemini-1.5-flash-001
   CREDENTIALS_FILE=testllm.json
   SESSION_NAME=faraid_calculator
   ```

## Configuration Options

- **PROJECT_ID**: Your Google Cloud Project ID
- **LOCATION**: Vertex AI location (us-central1, us-east1, us-west1, asia-southeast1, etc.)
- **GEMINI_MODEL**: Gemini model to use (gemini-1.5-flash-001, gemini-1.5-pro-001, etc.)
- **CREDENTIALS_FILE**: Path to your service account JSON file (relative to project root)
- **SESSION_NAME**: PHP session name (optional, defaults to 'faraid_calculator')

## Requirements

- PHP 7.4 or higher
- cURL extension enabled
- OpenSSL extension enabled
- Session support enabled
- Google Cloud service account JSON file

## Google Cloud Setup

1. Enable Vertex AI API in your Google Cloud Console
2. Create a service account with Vertex AI User role
3. Download the service account JSON key
4. Place it in the project root as `testllm.json` (or update CREDENTIALS_FILE in .env)

## Usage

1. Start your PHP server:
   ```bash
   php -S localhost:8000
   ```

2. Open your browser and navigate to:
   ```
   http://localhost:8000
   ```

3. Type "hi" to start the Faraid calculator conversation
