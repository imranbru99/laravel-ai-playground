<?php

namespace App\Http\Controllers;

use App\Actions\Playground\ExportConversation;
use App\Models\Conversation;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConversationExportController extends Controller
{
    public function __construct(
        private readonly ExportConversation $exporter,
    ) {}

    public function markdown(Conversation $conversation): Response
    {
        Gate::authorize('view', $conversation);

        $slug = Str::slug($conversation->title) ?: 'conversation';

        return response($this->exporter->toMarkdown($conversation), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$slug}-{$conversation->id}.md\"",
        ]);
    }

    public function json(Conversation $conversation): Response
    {
        Gate::authorize('view', $conversation);

        $slug = Str::slug($conversation->title) ?: 'conversation';

        return response(
            json_encode($this->exporter->toArray($conversation), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}',
            200,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$slug}-{$conversation->id}.json\"",
            ]
        );
    }
}
