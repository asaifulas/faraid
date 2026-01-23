# Faraid Calculator

A web-based Islamic Inheritance (Faraid) calculator powered by Google's Gemini AI. This application provides an interactive chat interface to help calculate the distribution of inheritance according to Islamic law.

## Screenshots

![Faraid Calculator Interface](ss1.png)

![Faraid Calculator Chat](ss2.png)

## Features

- 🤖 **AI-Powered Calculations**: Uses Google Gemini AI to guide users through Faraid calculations
- 💬 **Interactive Chat Interface**: Natural conversation flow to gather inheritance information
- 🎨 **Modern UI**: Clean, dark-themed interface optimized for desktop and mobile
- ⚙️ **Easy Configuration**: Environment-based configuration via `.env` file
- 🔒 **Secure**: Uses Google Cloud service account authentication
- 📱 **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices

## Requirements

- PHP 7.4 or higher
- cURL extension enabled
- OpenSSL extension enabled
- Session support enabled
- Google Cloud Project with:
  - Vertex AI API enabled
  - Service account with Vertex AI User role
  - Service account JSON key file

## Installation

1. **Clone or download the project**
   ```bash
   cd faraid
   ```

2. **Set up environment configuration**
   ```bash
   cp env.example .env
   ```

3. **Edit `.env` file with your configuration**
   ```env
   PROJECT_ID=your-google-cloud-project-id
   LOCATION=us-central1
   GEMINI_MODEL=gemini-1.5-flash-001
   CREDENTIALS_FILE=cred.json
   SESSION_NAME=faraid_calculator
   ```

4. **Place your Google Cloud service account JSON file**
   - Download your service account key from Google Cloud Console
   - Save it as `cred.json` in the project root (or update `CREDENTIALS_FILE` in `.env`)

5. **Enable Vertex AI API**
   - Go to [Google Cloud Console](https://console.cloud.google.com/)
   - Navigate to "APIs & Services" > "Library"
   - Search for "Vertex AI API" and enable it

## Configuration

### Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `PROJECT_ID` | Your Google Cloud Project ID | `mainsukasuka` |
| `LOCATION` | Vertex AI location | `us-central1` |
| `GEMINI_MODEL` | Gemini model version | `gemini-1.5-flash-001` |
| `CREDENTIALS_FILE` | Path to service account JSON | `cred.json` |
| `SESSION_NAME` | PHP session name | `faraid_calculator` |

### Supported Locations

- `us-central1` (Iowa, USA)
- `us-east1` (South Carolina, USA)
- `us-west1` (Oregon, USA)
- `asia-southeast1` (Singapore)
- `us` (Multi-region)

### Supported Models

- `gemini-1.5-flash-001` (Fast, cost-effective)
- `gemini-1.5-flash-002`
- `gemini-1.5-pro-001` (More capable)
- `gemini-1.5-pro-002`

## Usage

1. **Start the PHP development server**
   ```bash
   php -S localhost:8000
   ```

2. **Open your browser**
   Navigate to: `http://localhost:8000`

3. **Start the calculator**
   - Type **"hi"** or **"hello"** to activate the Faraid calculator
   - The AI will guide you through questions about:
     - Total estate value
     - Debts and liabilities
     - Heirs and their relationships (spouse, children, parents, siblings, etc.)

4. **Get your calculation**
   - Answer the questions as prompted
   - The AI will calculate and present the Faraid distribution according to Islamic inheritance rules

## How It Works

1. **Activation**: User types "hi" to start a new calculation session
2. **Information Gathering**: Gemini AI asks questions one at a time to collect necessary information
3. **Calculation**: Once all information is gathered, the AI calculates the inheritance distribution
4. **Presentation**: Results are displayed in a clear, formatted response

## Project Structure

```
faraid/
├── index.php          # Main application file (single-file POC)
├── cred.json          # Google Cloud service account credentials
├── .env               # Environment configuration (create from env.example)
├── env.example        # Example environment file
├── README.md          # This file
└── SETUP.md           # Detailed setup instructions
```

## Google Cloud Setup

### Step 1: Create a Service Account

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Navigate to "IAM & Admin" > "Service Accounts"
3. Click "Create Service Account"
4. Give it a name (e.g., "faraid-calculator")
5. Grant it the **"Vertex AI User"** role
6. Create and download a JSON key

### Step 2: Enable APIs

1. Go to "APIs & Services" > "Library"
2. Enable the following APIs:
   - **Vertex AI API**
   - **Cloud Resource Manager API** (if needed)

### Step 3: Configure Your Project

1. Copy `env.example` to `.env`
2. Set `PROJECT_ID` to your Google Cloud Project ID
3. Place the downloaded service account JSON file in the project root
4. Update `CREDENTIALS_FILE` in `.env` if using a different filename

## Troubleshooting

### "Vertex AI API error: HTTP 404"

- Ensure Vertex AI API is enabled in your Google Cloud project
- Verify your `PROJECT_ID` is correct
- Check that your service account has the "Vertex AI User" role
- Try a different `LOCATION` in your `.env` file

### "Failed to get access token"

- Verify your service account JSON file is valid
- Check that the file path in `CREDENTIALS_FILE` is correct
- Ensure the service account has proper permissions

### "Credentials file not found"

- Make sure `cred.json` exists in the project root
- Or update `CREDENTIALS_FILE` in `.env` to point to the correct file

## Security Notes

- **Never commit** `.env` or `cred.json` to version control
- Keep your service account keys secure
- Use environment variables for sensitive configuration in production
- Consider using Google Cloud Secret Manager for production deployments

## License

This is a proof-of-concept (POC) project. Use at your own discretion.

## Support

For issues related to:
- **Google Cloud**: Check [Vertex AI Documentation](https://cloud.google.com/vertex-ai/docs)
- **Gemini Models**: See [Gemini API Documentation](https://ai.google.dev/docs)
- **Faraid Rules**: Consult with Islamic scholars for accurate inheritance calculations

## Contributing

This is a POC project. Feel free to fork and modify for your needs.

---

**Note**: This calculator is a tool to assist with Faraid calculations. For legal and religious matters, always consult with qualified Islamic scholars and legal experts.
