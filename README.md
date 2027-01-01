# 🚀 Laravel AI Email Assistant

AI-powered email generation for Laravel 12 and 13 with support for OpenAI and Google Gemini.

Generate professional, customizable emails using reusable templates and AI directly from your Laravel application.

## 🧠 Features

- ✅ OpenAI support
- ✅ Google Gemini support
- ✅ Common AI client interface
- ✅ Provider adapter architecture
- ✅ AI-powered email generation
- ✅ Reusable email templates
- ✅ Built-in email templates
- ✅ Custom `.txt` and `.html` templates
- ✅ Predefined email tones
- ✅ Plain text and HTML output
- ✅ Laravel configuration publishing
- ✅ Placeholder replacement using `{{variable}}`
- ✅ Centralized Laravel logging
- ✅ Error handling
- ✅ Template path validation and security checks
- ✅ Laravel 12 and 13 support
- ✅ PHP 8.2+

---

## 📦 Installation

Install the package using Composer:

```bash
composer require omdiaries/laravel-ai-email-assistant
```

## Publish Configuration

Publish the package configuration file:

```bash
php artisan vendor:publish --tag=ai-email-assistant-config
```

The configuration file will be available at:

```text
config/aiemail.php
```

---

## ⚙️ Configuration

The package supports OpenAI and Google Gemini as AI providers.

### Select AI Provider

Set the default provider in your `.env` file:

```env
AI_PROVIDER=openai
```

Supported providers:

```text
openai
gemini
```

### OpenAI Configuration

```env
OPENAI_API_KEY=your_openai_api_key
OPENAI_MODEL=gpt-4o-mini
```

### Google Gemini Configuration

```env
GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-1.5-flash
```

Use a model currently supported by your provider account and API.

You only need to provide the API key for the provider you intend to use.

### Email Tone

Configure the default email tone:

```env
AI_EMAIL_TONE=friendly
```

Supported tones:

| Tone | Description |
|---|---|
| `friendly` | Natural and conversational |
| `formal` | Professional and polite |
| `marketing` | Engaging and promotional |

Only these predefined tones are supported.

### Email Output

Configure the default output format:

```env
AI_EMAIL_OUTPUT=html
```

Supported formats:

```text
plain
html
```

### Complete `.env` Example

```env
AI_PROVIDER=openai

OPENAI_API_KEY=your_openai_api_key
OPENAI_MODEL=gpt-4o-mini

GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-1.5-flash

AI_EMAIL_TONE=friendly
AI_EMAIL_OUTPUT=html
```

---

## ✉️ Generate an AI Email

Use the `AIEmail` Facade to generate an email from a template.

```php
use OmDiaries\AIEmailAssistant\Facades\AIEmail;

$email = AIEmail::generate('welcome', [
    'customer_name' => 'John',
    'product' => 'My Product',
    'company_name' => 'Om Diaries',
]);
```

The package:

1. Resolves the requested email template.
2. Replaces the template placeholders.
3. Builds an AI prompt using the configured tone and output format.
4. Sends the prompt to the configured AI provider.
5. Returns the generated email content.

You can also use the service directly:

```php
use OmDiaries\AIEmailAssistant\Services\AIEmailService;

$service = app(AIEmailService::class);

$email = $service->generate('welcome', [
    'customer_name' => 'John',
    'product' => 'My Product',
    'company_name' => 'Om Diaries',
]);
```

---

## 📝 Email Templates

Built-in templates include:

- `welcome`
- `follow_up`
- `invoice`
- `support`

Custom templates are loaded from:

```text
resources/ai-templates/
```

### Plain Text Template

Create:

`resources/ai-templates/welcome.txt`

```text
Subject: Welcome to {{product}}

Hello {{customer_name}},

Welcome to {{product}}! We're excited to have you.

Best regards,
{{company_name}}
```

### HTML Template

Create:

`resources/ai-templates/welcome.html`

When HTML output is requested, the HTML template is preferred. If it is unavailable, the package falls back to the `.txt` template.

### Template Resolution

Templates are resolved in this order:

1. HTML template when HTML output is requested and a matching `.html` file exists.
2. Plain text `.txt` template.
3. Built-in package template.
4. An exception is thrown if the requested template does not exist.

Custom templates are checked against the allowed template directory to prevent path traversal.

---

## 🔤 Template Placeholders

Templates can use placeholders such as:

```text
{{customer_name}}
{{product}}
{{company_name}}
```

Pass values when generating the email:

```php
$email = AIEmail::generate('welcome', [
    'customer_name' => 'John',
    'product' => 'My Product',
    'company_name' => 'My Company',
]);
```

Dynamic values are escaped when HTML output is enabled.

---

## 🎨 Email Tones

The package supports three predefined email tones:

### Friendly

Creates natural, conversational emails.

### Formal

Creates professional and polite emails.

### Marketing

Creates engaging and promotional emails.

Configure your preferred tone:

```env
AI_EMAIL_TONE=friendly
```

---

## 📄 Output Formats

### Plain Text

```env
AI_EMAIL_OUTPUT=plain
```

### HTML

```env
AI_EMAIL_OUTPUT=html
```

The configured AI provider receives instructions to generate the requested output format.

**Security note:** If you display generated HTML in a browser or email application, sanitize the generated content using an appropriate HTML sanitizer before rendering it.

---

## 🖥️ Artisan Command

The package provides an Artisan command to test AI email generation.

Run using the default configuration:

```bash
php artisan aiemail:test
```

Choose a provider, tone, and output format:

```bash
php artisan aiemail:test --provider=gemini --tone=formal --output=html
```

Supported options:

| Option | Supported values |
|---|---|
| `--provider` | `openai`, `gemini` |
| `--tone` | `friendly`, `formal`, `marketing` |
| `--output` | `plain`, `html` |

The command generates a sample welcome email using the selected configuration.

---

## 🤖 Supported AI Providers

### OpenAI

Adapter:

```text
src/Adapters/OpenAIAdapter.php
```

Configuration:

```env
AI_PROVIDER=openai
OPENAI_API_KEY=your_openai_api_key
OPENAI_MODEL=gpt-4o-mini
```

### Google Gemini

Adapter:

```text
src/Adapters/GeminiAdapter.php
```

Configuration:

```env
AI_PROVIDER=gemini
GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-1.5-flash
```

Both providers implement the same `AIClientInterface` through the shared adapter architecture.

---

## 🧩 AI Provider Architecture

The package follows an adapter-based architecture using a common interface.

### Common Contract

```text
OmDiaries\AIEmailAssistant\Contracts\AIClientInterface
```

Generic AI text generation:

```php
public function generate(
    string $prompt,
    array $options = []
): string;
```

Email generation:

```php
public function generateEmail(
    string $prompt,
    string $tone = 'friendly',
    string $output = 'plain'
): string;
```

### Architecture

```text
src/
├── Adapters/
│   ├── AbstractAIAdapter.php
│   ├── OpenAIAdapter.php
│   └── GeminiAdapter.php
├── Console/
│   └── TestAIEmailCommand.php
├── Contracts/
│   └── AIClientInterface.php
├── Facades/
│   └── AIEmail.php
├── Services/
│   └── AIEmailService.php
├── Support/
│   └── PromptTemplates.php
└── AIEmailServiceProvider.php

config/
└── aiemail.php

resources/
└── ai-templates/
```

### How It Works

- `AIClientInterface`: Defines the common AI client contract.
- `AbstractAIAdapter`: Provides shared provider API handling.
- `OpenAIAdapter`: Handles OpenAI API communication.
- `GeminiAdapter`: Handles Google Gemini API communication.
- `AIEmailService`: Manages email generation and provider selection.
- `PromptTemplates`: Manages built-in and custom email templates.
- `AIEmail`: Provides a Laravel Facade for convenient access.
- `AIEmailServiceProvider`: Registers the package services and configuration.
- `TestAIEmailCommand`: Provides an Artisan command for testing email generation.

---

## 🔧 Generic AI Text Generation

The provider adapters support generic text generation through the common interface.

Example:

```php
$client = app(\OmDiaries\AIEmailAssistant\Adapters\OpenAIAdapter::class);

$response = $client->generate(
    'Summarize this customer message',
    [
        'temperature' => 0.2,
    ]
);
```

Provider-specific options can be passed through the `$options` array, subject to the adapter's supported options.

---

## 🔧 Adding a New AI Provider

The package uses a shared adapter architecture, making it possible to add additional AI providers.

To add a new provider:

1. Create a new adapter extending `AbstractAIAdapter`.
2. Implement the provider-specific API communication.
3. Add the provider to the allowed provider list in `AIEmailService`.
4. Add the adapter to the `getClient()` provider resolver.
5. Add the provider's API key and model configuration to `config/aiemail.php`.

Example structure:

```text
src/
└── Adapters/
    └── YourAIProviderAdapter.php
```

Your adapter should implement the common `AIClientInterface` contract through the shared adapter architecture.

---

## 🔐 Security

The package includes validation for provider selection, email tones, output formats, template names, and template paths.

Security recommendations:

- Never commit API keys to your repository.
- Store API keys in your application's `.env` file.
- Ensure `.env` is excluded from version control.
- Keep your API keys private.
- Rotate API keys if they are accidentally exposed.
- Sanitize generated HTML before rendering it in a browser.

Example:

```env
OPENAI_API_KEY=your_openai_api_key
GEMINI_API_KEY=your_gemini_api_key
```

---

## 🧪 Validation

Validate Composer configuration:

```bash
composer validate
```

Check dependencies for known security advisories:

```bash
composer audit
```

The repository's GitHub Actions workflow can also be used to check the package's automated PHP validation and testing.

---

## 📁 Project Structure

```text
laravel-ai-email-assistant/
│
├── src/
│   ├── Adapters/
│   │   ├── AbstractAIAdapter.php
│   │   ├── OpenAIAdapter.php
│   │   └── GeminiAdapter.php
│   │
│   ├── Console/
│   │   └── TestAIEmailCommand.php
│   │
│   ├── Contracts/
│   │   └── AIClientInterface.php
│   │
│   ├── Facades/
│   │   └── AIEmail.php
│   │
│   ├── Services/
│   │   └── AIEmailService.php
│   │
│   ├── Support/
│   │   └── PromptTemplates.php
│   │
│   └── AIEmailServiceProvider.php
│
├── config/
│   └── aiemail.php
│
├── resources/
│   └── ai-templates/
│
├── composer.json
├── README.md
└── LICENSE
```

---

## 📋 Requirements

- PHP `^8.2`
- Laravel 12
- Laravel 13
- Composer 2
- API key for the selected AI provider

### Compatibility

| Component | Supported versions |
|---|---|
| PHP | 8.2, 8.3, 8.4 |
| Laravel | 12, 13 |
| AI providers | OpenAI, Google Gemini |

---

## 🤝 Contributing

Contributions are welcome!

You can contribute by:

- Reporting bugs
- Suggesting new features
- Improving existing functionality
- Adding new AI provider adapters
- Improving documentation
- Submitting pull requests

For major features or architectural changes, please open an issue first to discuss the proposal.

---

## 🪪 License

This package is open-source software licensed under the MIT License.

© 2027 Om Diaries

---

## 🔗 Links

- **GitHub:** https://github.com/intel1590/laravel-ai-email-assistant
- **Packagist:** https://packagist.org/packages/omdiaries/laravel-ai-email-assistant

If you find this package useful, consider giving it a ⭐ on GitHub.

Contributions, suggestions, and feedback are always welcome!