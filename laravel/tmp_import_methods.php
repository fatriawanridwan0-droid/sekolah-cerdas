    public function importAssignment(Request $request)
    {
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        return view('teacher.assignment-import', compact('options'));
    }

    public function previewImportAssignment(Request $request)
    {
        $request->validate([
            'document' => ['nullable', 'file', 'max:10240'],
            'raw_text' => ['nullable', 'string', 'max:200000'],
        ]);
        $text = trim((string)$request->input('raw_text', ''));
        $warning = null;
        $originalName = null;
        $storedName = null;
        $file = $request->file('document');
        if ($file) {
            $originalName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $storedName = \Illuminate\Support\Str::uuid()->toString() . '.' . $ext;
            $file->storeAs('assignment-imports', $storedName, 'uploads');
            $extracted = \App\Support\AssignmentImport::extractText(\Illuminate\Support\Facades\Storage::disk('uploads')->path('assignment-imports/'.$storedName), $originalName, $file->getMimeType());
            if ($text === '') $text = $extracted['text'] ?? '';
            $warning = $extracted['warning'] ?? null;
        }
        if ($text === '') {
            return back()->with('flash', ['type'=>'warning','message'=>($warning ?: 'Tidak ada teks yang bisa dibaca. Tempel teks soal secara manual.')])->withInput();
        }
        $questions = \App\Support\AssignmentImport::parseQuestions($text);
        $options = DB::table('teaching_assignments as ta')
            ->join('classes as c', 'c.id', '=', 'ta.class_id')
            ->join('subjects as s', 's.id', '=', 'ta.subject_id')
            ->where('ta.teacher_id', $request->user()->id)
            ->select('ta.class_id', 'ta.subject_id', 'c.name as class_name', 's.name as subject_name')
            ->orderBy('c.name')->orderBy('s.name')->get();
        $prefill = [
            'title' => old('title', $originalName ? pathinfo($originalName, PATHINFO_FILENAME) : 'Tugas Import'),
            'kind' => old('kind','tugas'),
            'assignment_type' => old('assignment_type','mixed'),
        ];
        return view('teacher.assignment-import-preview', compact('options','questions','text','warning','originalName','storedName','prefill'));
    }
