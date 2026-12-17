<?php

namespace App\Livewire\Labs;

use App\Ai\Schemas\DynamicSchemaBuilder;
use App\Ai\Tools\CalculatorTool;
use App\Ai\Tools\CurrentTimeTool;
use App\Ai\Tools\ProductSearchTool;
use App\DTOs\RunRequest;
use App\Enums\Capability;
use App\Models\AiModel;
use App\Models\Attachment;
use App\Models\User;
use App\Services\Playground\ErrorMapper;
use App\Services\Playground\PlaygroundRunner;
use App\Services\Registry\ModelRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Files\Image;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

#[Layout('components.layouts.app')]
#[Title('Advanced Labs')]
class AdvancedLabs extends Component
{
    use WithFileUploads;

    public string $activeTab = 'structured';

    public string $provider = '';

    public string $model = '';

    public string $prompt = '';

    /**
     * Structured Output visual schema fields.
     *
     * @var list<array{name: string, type: string, description: string, required: bool}>
     */
    public array $schemaFields = [
        ['name' => 'summary', 'type' => 'string', 'description' => 'One sentence summary', 'required' => true],
        ['name' => 'sentiment', 'type' => 'string', 'description' => 'positive, neutral, or negative', 'required' => true],
        ['name' => 'score', 'type' => 'integer', 'description' => 'Confidence score from 1 to 100', 'required' => true],
        ['name' => 'tags', 'type' => 'array', 'description' => 'Short topic tags', 'required' => false],
    ];

    /** @var list<string> */
    public array $enabledTools = ['calculator', 'current_time', 'product_search'];

    public int $maxSteps = 4;

    public ?TemporaryUploadedFile $uploadedFile = null;

    public ?string $resultText = null;

    /** @var array<string, mixed>|null */
    public ?array $structuredResult = null;

    /** @var list<string> */
    public array $schemaErrors = [];

    /** @var list<array<string, mixed>> */
    public array $toolTrace = [];

    public ?string $errorMessage = null;

    public ?int $lastRunId = null;

    public ?string $costLabel = null;

    public ?int $latencyMs = null;

    public function mount(ModelRegistry $registry): void
    {
        $first = $registry->enabledProviders()->first();

        if ($first !== null) {
            $this->provider = $first->slug;
            $default = $registry->defaultModelForProvider($this->provider);

            if ($default instanceof AiModel) {
                $this->model = $default->model_id;
            }
        }
    }

    public function updatedProvider(string $value, ModelRegistry $registry): void
    {
        $default = $registry->defaultModelForProvider($value);
        $this->model = $default instanceof AiModel ? $default->model_id : '';
    }

    public function addSchemaField(): void
    {
        $this->schemaFields[] = [
            'name' => 'field_'.(count($this->schemaFields) + 1),
            'type' => 'string',
            'description' => '',
            'required' => true,
        ];
    }

    public function removeSchemaField(int $index): void
    {
        if (count($this->schemaFields) <= 1) {
            return;
        }

        unset($this->schemaFields[$index]);
        $this->schemaFields = array_values($this->schemaFields);
    }

    public function runStructured(PlaygroundRunner $runner, ErrorMapper $errorMapper): void
    {
        $this->resetOutput();
        $this->validate([
            'prompt' => ['required', 'string', 'max:16000'],
            'schemaFields' => ['required', 'array', 'min:1'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $definition = ['fields' => $this->schemaFields];

        try {
            $result = $runner->run(new RunRequest(
                provider: $this->provider,
                model: $this->model,
                prompt: $this->prompt,
                user: $user,
                mode: 'structured',
                jsonSchemaDefinition: $definition,
                ipAddress: request()->ip(),
            ));

            $this->lastRunId = $result->run->id;
            $this->costLabel = $result->usage->formattedCost();
            $this->latencyMs = $result->usage->latencyMs;

            if ($result->errorMessage !== null) {
                $this->errorMessage = $result->errorMessage;

                return;
            }

            $payload = $result->structuredOutput;

            if ($payload === null && filled($result->text)) {
                $decoded = json_decode($result->text, true);
                $payload = is_array($decoded) ? $decoded : null;
            }

            if ($payload === null) {
                $this->schemaErrors = ['Model response was not valid JSON matching the requested schema.'];
                $this->resultText = $result->text;

                return;
            }

            $this->structuredResult = $payload;
            $this->schemaErrors = DynamicSchemaBuilder::validatePayload($payload, $definition);
        } catch (Throwable $exception) {
            $this->errorMessage = $errorMapper->map($exception)['message'];
        }
    }

    public function runTools(PlaygroundRunner $runner, ErrorMapper $errorMapper): void
    {
        $this->resetOutput();
        $this->validate([
            'prompt' => ['required', 'string', 'max:16000'],
            'maxSteps' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $tools = [];

        if (in_array('calculator', $this->enabledTools, true)) {
            $tools[] = new CalculatorTool;
        }
        if (in_array('current_time', $this->enabledTools, true)) {
            $tools[] = new CurrentTimeTool;
        }
        if (in_array('product_search', $this->enabledTools, true)) {
            $tools[] = new ProductSearchTool;
        }

        if ($tools === []) {
            $this->errorMessage = 'Select at least one safe demo tool to run this lab.';

            return;
        }

        try {
            $result = $runner->run(new RunRequest(
                provider: $this->provider,
                model: $this->model,
                prompt: $this->prompt,
                user: $user,
                mode: 'tools',
                maxSteps: min(5, max(1, $this->maxSteps)),
                tools: $tools,
                ipAddress: request()->ip(),
            ));

            $this->lastRunId = $result->run->id;
            $this->resultText = $result->text;
            $this->toolTrace = $result->toolTrace;
            $this->errorMessage = $result->errorMessage;
            $this->costLabel = $result->usage->formattedCost();
            $this->latencyMs = $result->usage->latencyMs;
        } catch (Throwable $exception) {
            $this->errorMessage = $errorMapper->map($exception)['message'];
        }
    }

    public function runVisionOrDocument(PlaygroundRunner $runner, ErrorMapper $errorMapper): void
    {
        $this->resetOutput();
        $this->validate([
            'prompt' => ['required', 'string', 'max:16000'],
            'uploadedFile' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        /** @var TemporaryUploadedFile $file */
        $file = $this->uploadedFile;

        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $storedPath = $file->storeAs('attachments/'.now()->format('Y-m-d'), Str::ulid().'.'.$ext, 'local');

        if ($storedPath === false) {
            $this->errorMessage = 'Could not store uploaded file securely.';

            return;
        }

        $sdkAttachment = $mime === 'application/pdf'
            ? Document::fromStorage($storedPath, 'local')
            : Image::fromStorage($storedPath, 'local');

        try {
            $result = $runner->run(new RunRequest(
                provider: $this->provider,
                model: $this->model,
                prompt: $this->prompt,
                user: $user,
                mode: 'vision',
                attachments: [$sdkAttachment],
                ipAddress: request()->ip(),
            ));

            Attachment::create([
                'run_id' => $result->run->id,
                'disk' => 'local',
                'path' => $storedPath,
                'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
                'mime' => $mime,
                'size' => (int) $file->getSize(),
                'expires_at' => now()->addHours(24),
            ]);

            $this->lastRunId = $result->run->id;
            $this->resultText = $result->text;
            $this->errorMessage = $result->errorMessage;
            $this->costLabel = $result->usage->formattedCost();
            $this->latencyMs = $result->usage->latencyMs;
            $this->uploadedFile = null;
        } catch (Throwable $exception) {
            $this->errorMessage = $errorMapper->map($exception)['message'];
        }
    }

    private function resetOutput(): void
    {
        $this->resultText = null;
        $this->structuredResult = null;
        $this->schemaErrors = [];
        $this->toolTrace = [];
        $this->errorMessage = null;
        $this->lastRunId = null;
        $this->costLabel = null;
        $this->latencyMs = null;
    }

    public function render(ModelRegistry $registry): View
    {
        $providers = $registry->enabledProviders();
        $models = $registry->enabledModels($this->provider ?: null);
        $selectedModel = ($this->provider !== '' && $this->model !== '')
            ? $registry->findEnabledModel($this->provider, $this->model)
            : $models->first();

        return view('livewire.labs.advanced-labs', [
            'providers' => $providers,
            'models' => $models,
            'selectedModel' => $selectedModel,
            'supportsStructured' => $selectedModel?->supports(Capability::StructuredOutput) ?? false,
            'supportsTools' => $selectedModel?->supports(Capability::Tools) ?? false,
            'supportsVision' => $selectedModel?->supports(Capability::Vision) ?? false,
            'supportsDocuments' => $selectedModel?->supports(Capability::Documents) ?? false,
        ]);
    }
}
