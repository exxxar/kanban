<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use App\Models\BoardNote;
use Illuminate\Http\Request;

class BoardNoteController extends Controller
{
    public function index(string $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        return response()->json(['notes' => BoardNote::where('board_id', $board->id)->latest('updated_at')->get()]);
    }

    public function store(Request $request, string $uuid)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $data = $request->validate(['title' => ['nullable', 'string', 'max:255'], 'content' => ['required', 'string', 'max:100000']]);
        $note = BoardNote::create([
            'board_id' => $board->id,
            'created_by' => $request->user()?->id,
            'title' => $this->resolveTitle($data['title'] ?? '', $data['content']),
            'content' => $this->sanitizeHtml($data['content']),
        ]);
        return response()->json(['note' => $note], 201);
    }

    public function update(Request $request, string $uuid, int $note)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        $record = BoardNote::where('board_id', $board->id)->findOrFail($note);
        $data = $request->validate(['title' => ['nullable', 'string', 'max:255'], 'content' => ['required', 'string', 'max:100000']]);
        $record->update(['title' => $this->resolveTitle($data['title'] ?? '', $data['content']), 'content' => $this->sanitizeHtml($data['content'])]);
        return response()->json(['note' => $record->fresh()]);
    }

    public function destroy(string $uuid, int $note)
    {
        $board = Board::where('uuid', $uuid)->firstOrFail();
        BoardNote::where('board_id', $board->id)->findOrFail($note)->delete();
        return response()->json(['success' => true]);
    }

    private function resolveTitle(string $title, string $content): string
    {
        $title = trim($title);
        if ($title !== '') return $title;
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($content)));
        return mb_substr($plain !== '' ? $plain : 'Новая заметка', 0, 120);
    }

    private function sanitizeHtml(string $html): string
    {
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><h2><h3><ul><ol><li><blockquote><a>');
        // Удаляем обработчики событий и небезопасные схемы ссылок.
        $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
        $html = preg_replace('/href\s*=\s*(["\'])\s*(javascript:|data:)[^"\']*\1/i', 'href="#"', $html);
        return $html;
    }
}
