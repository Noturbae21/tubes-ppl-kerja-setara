<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class CandidateDocumentService
{
    /**
     * @return array<int, array{type: string, name: string, path: string}>
     */
    public function documentsFor(User $user): array
    {
        $documents = is_array($user->application_documents) ? $user->application_documents : [];
        $resumePath = $user->resume_file;

        if (
            is_string($resumePath)
            && $resumePath !== ''
            && ! collect($documents)->contains('path', $resumePath)
        ) {
            array_unshift($documents, [
                'type' => 'cv',
                'name' => basename($resumePath),
                'path' => $resumePath,
            ]);
        }

        $validDocuments = [];

        foreach ($documents as $document) {
            if (! is_array($document)) {
                continue;
            }

            $type = $document['type'] ?? null;
            $path = $document['path'] ?? null;
            $directory = $type === 'cv' ? 'resumes/' : ($type === 'portfolio' ? 'portfolios/' : null);

            if (
                ! is_string($path)
                || $directory === null
                || ! str_starts_with($path, $directory)
                || ! Storage::disk('public')->exists($path)
            ) {
                continue;
            }

            $validDocuments[] = [
                'type' => $type,
                'name' => is_string($document['name'] ?? null) && $document['name'] !== ''
                    ? $document['name']
                    : basename($path),
                'path' => $path,
            ];
        }

        return array_values($validDocuments);
    }

    /**
     * @return array{type: string, name: string, path: string}
     */
    public function storeUploadedDocument(UploadedFile $file, string $type): array
    {
        if (! in_array($type, ['cv', 'portfolio'], true)) {
            throw new \InvalidArgumentException('Unsupported candidate document type.');
        }

        $directory = $type === 'cv' ? 'resumes' : 'portfolios';
        $name = $file->getClientOriginalName();
        $fileName = Str::slug(pathinfo($name, PATHINFO_FILENAME)) ?: $type;
        $path = $file->storeAs($directory, $fileName.'-'.Str::uuid().'.pdf', 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Failed to store candidate document.');
        }

        return [
            'type' => $type,
            'name' => $name,
            'path' => $path,
        ];
    }

    /**
     * @param  array<int, array{type: string, name: string, path: string}>  $documents
     */
    public function synchronize(User $user, array $documents): void
    {
        $primaryResume = collect($documents)->firstWhere('type', 'cv');

        $user->forceFill([
            'application_documents' => array_values($documents),
            'resume_file' => $primaryResume['path'] ?? null,
        ])->save();
    }
}
