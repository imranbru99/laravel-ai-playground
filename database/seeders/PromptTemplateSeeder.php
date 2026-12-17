<?php

namespace Database\Seeders;

use App\Models\PromptTemplate;
use Illuminate\Database\Seeder;

class PromptTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            // Laravel (6)
            ['Laravel', 'Laravel Form Request & Validation', "Write a Laravel 13 Form Request class for {{resource_name}} with validation rules for these fields:\n{{fields}}\nInclude custom error messages and strict PHP 8.4 types."],
            ['Laravel', 'Eloquent N+1 Query Optimizer', "Analyze this Laravel Eloquent query and controller snippet for N+1 queries, missing indexes, and memory usage:\n\n```php\n{{code}}\n```\nProvide an optimized version and a matching database migration for recommended indexes."],
            ['Laravel', 'Pest Feature Test Generator', "Write Pest feature tests for the following Laravel endpoint or action:\nEndpoint: {{endpoint}}\nBehavior: {{behavior}}\nInclude happy path, validation failure, and authorization (403) cases."],
            ['Laravel', 'Laravel Policy & Gate Designer', "Design a Laravel Policy class for the {{model_name}} model with these role rules:\n{{rules}}\nReturn clean PHP 8.4 code with explicit return types."],
            ['Laravel', 'Queued Job with Idempotency & Retries', 'Create a Laravel queued job named {{job_name}} that performs {{task}}. Include backoff strategy, `uniqueId()`, failure handling, and Horizon queue configuration.'],
            ['Laravel', 'Laravel AI SDK Agent Class', 'Write a Laravel AI SDK (`laravel/ai`) Agent class for {{use_case}} with instructions, typed schema or tools, and a controller endpoint that streams the response.'],

            // Coding (6)
            ['Coding', 'Pull Request Code Review', "Review the following {{language}} diff for bugs, security risks, edge cases, and readability. Group findings into Critical, Warning, and Nitpick:\n\n{{diff}}"],
            ['Coding', 'Regex Builder & Explainer', 'Build a regular expression in {{flavor}} that matches {{pattern_description}}. Explain every token and give 5 matching and 5 non-matching test cases.'],
            ['Coding', 'SQL Query Tuner', "Optimize this {{database}} SQL query for a table with {{row_count}} rows. Suggest composite indexes and explain the execution plan:\n\n```sql\n{{sql}}\n```"],
            ['Coding', 'Legacy Function Refactoring', "Refactor this {{language}} code to improve clarity, reduce cyclomatic complexity, and preserve behavior:\n\n{{code}}"],
            ['Coding', 'API Error Contract Designer', 'Design consistent JSON error responses (RFC 9457 Problem Details) for a {{service_name}} API covering validation, auth, rate limiting, and upstream failures.'],
            ['Coding', 'System Architecture Trade-off Matrix', 'Compare {{option_a}} vs {{option_b}} for {{workload}}. Present a concise trade-off table covering latency, cost, failure modes, and operational complexity.'],

            // Writing (5)
            ['Writing', 'Technical RFC / Design Doc', 'Draft a concise engineering RFC for {{project_title}}. Problem statement: {{problem}}. Include Goals, Non-Goals, Proposed Architecture, Risks, and Rollout Plan.'],
            ['Writing', 'Changelog & Release Notes', "Turn these raw commit summaries into clean, user-facing release notes grouped by Added, Improved, and Fixed:\n{{commits}}"],
            ['Writing', 'Executive Summary Condenser', "Summarize the following document in {{word_limit}} words for {{audience}}, ending with 3 concrete action items:\n\n{{text}}"],
            ['Writing', 'Clear Bug Report Writer', "Convert these rough notes into a reproducible GitHub bug report with Steps to Reproduce, Expected Result, Actual Result, and Environment:\n{{notes}}"],
            ['Writing', 'Documentation Quickstart Guide', 'Write a developer quickstart guide for {{tool_name}} covering prerequisites, installation, first working example, and common troubleshooting steps.'],

            // Marketing (5)
            ['Marketing', 'Developer Product Landing Hero', 'Write 3 headline + subheadline + CTA variations for a developer tool called {{product_name}} that helps {{target_audience}} solve {{pain_point}}. Avoid hype and buzzwords.'],
            ['Marketing', 'Feature Launch Email', 'Write a concise product announcement email for {{feature_name}} aimed at {{audience}}. Highlight the concrete benefit: {{benefit}}.'],
            ['Marketing', 'Comparison Page Outline', 'Create a fair, factual comparison outline between {{our_product}} and {{alternative}} for {{use_case}}, focusing on verifiable technical differences.'],
            ['Marketing', 'SEO Meta Title & Description Pack', 'Generate 5 SEO title tags (<=60 chars) and meta descriptions (<=155 chars) for a page about {{topic}} targeting the keyword {{keyword}}.'],
            ['Marketing', 'Social Launch Thread (Technical)', 'Write a 5-post technical launch thread explaining how {{product_name}} solves {{problem}}, including one concrete code or workflow takeaway per post.'],

            // Data Extraction (5)
            ['Data Extraction', 'Invoice JSON Extractor', "Extract vendor_name, invoice_number, issue_date, currency, line_items, and total_amount as strict JSON from the following invoice text:\n\n{{invoice_text}}"],
            ['Data Extraction', 'Support Ticket Classifier', "Classify the following customer message into category (billing, bug, feature_request, security, other), urgency (low, medium, high), and a 1-sentence summary as JSON:\n\n{{message}}"],
            ['Data Extraction', 'Meeting Action Items Extractor', "Extract all decisions, action items, owners, and due dates from these meeting notes as a Markdown table:\n\n{{transcript}}"],
            ['Data Extraction', 'Resume Skills Parser', "Parse the following candidate profile into JSON with fields: name, years_experience, primary_stack, frameworks, databases, and languages:\n\n{{resume_text}}"],
            ['Data Extraction', 'CSV / Unstructured Log Normalizer', "Normalize these messy log lines into clean JSON objects with timestamp, level, service, and message:\n\n{{logs}}"],

            // Bangla & English (6)
            ['Bangla & English', 'Bangla to English Technical Translator', "Translate the following Bangla technical text into natural, idiomatic English while preserving code terms and accuracy:\n\n{{bangla_text}}"],
            ['Bangla & English', 'English to Natural Bangla Translator', "নিচের ইংরেজি টেক্সটটি সহজ, সাবলীল এবং প্রাকৃতিক বাংলায় অনুবাদ করুন (প্রযুক্তিগত শব্দগুলো প্রয়োজনে ইংরেজিতেই রাখুন):\n\n{{english_text}}"],
            ['Bangla & English', 'বাংলা ব্লগ আর্টিকেল আউটলাইন', '{{topic}} বিষয়ে ডেভেলপারদের জন্য একটি তথ্যবহুল বাংলা ব্লগ পোস্টের বিস্তারিত আউটলাইন তৈরি করুন। টার্গেট পাঠক: {{audience}}।'],
            ['Bangla & English', 'বাংলা কাস্টমার সাপোর্ট রিপ্লাই', "একজন গ্রাহক নিচের সমস্যাটি জানিয়েছেন:\n{{customer_issue}}\nভদ্র, পরিষ্কার এবং সমাধানমুখী একটি বাংলা সাপোর্ট রিপ্লাই লিখুন।"],
            ['Bangla & English', 'Bilingual Product FAQ Generator', 'Create 5 clear FAQs about {{product_or_feature}} in both English and Bangla (each question followed by English answer and Bangla answer).'],
            ['Bangla & English', 'বাংলা মিটিং সারসংক্ষেপ (Meeting Summary)', "নিচের মিটিং নোটগুলো থেকে মূল সিদ্ধান্ত ও করণীয় (Action Items) বুলেট পয়েন্টে বাংলায় সাজিয়ে লিখুন:\n\n{{notes}}"],
        ];

        foreach ($templates as [$category, $title, $body]) {
            PromptTemplate::query()->updateOrCreate(
                [
                    'user_id' => null,
                    'title' => $title,
                ],
                [
                    'category' => $category,
                    'body' => $body,
                    'is_public' => true,
                ]
            );
        }
    }
}
