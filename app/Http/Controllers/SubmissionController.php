<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Paper;
use App\Models\PageContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Mail\SubmissionConfirmation;
use Illuminate\Validation\ValidationException;

class SubmissionController extends Controller
{
    /**
     * Display the submission page.
     */
    public function index()
    {
        return view('submission', [
            'submissionsEnabled' => PageContent::submissionsEnabled(),
        ]);
    }

    /**
     * Handle an incoming paper submission.
     */
    public function store(Request $request)
    {
        if (! PageContent::submissionsEnabled()) {
            return redirect()
                ->route('submission')
                ->with('submission_closed', 'Paper submissions are currently closed.');
        }

        $request->validate([
            'submission_option' => 'required|string|in:full_submission,abstract_submission',
            'title' => 'required|string|max:255',
            'track' => 'required|string|max:255',
            'abstract' => 'required|string',
            'keywords' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'affiliation' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'file' => 'required|file|mimes:pdf,docx|max:10240',
            'originality' => 'required|accepted',
            'copyright' => 'required|accepted',
            'attendance' => 'required|accepted',
        ]);

        $uploadedFile = $request->file('file');
        $extension = $uploadedFile->guessExtension();

        if (! in_array($extension, ['pdf', 'docx'], true)) {
            throw ValidationException::withMessages([
                'file' => 'The paper must be a PDF or DOCX file.',
            ]);
        }

        $filePath = $extension === 'pdf'
            ? $uploadedFile->store('papers', 'local')
            : null;
        $docxFilePath = $extension === 'docx'
            ? $uploadedFile->store('papers', 'local')
            : null;

        // Find or create user
        $randomPassword = Str::random(10);
        $user = User::firstOrCreate(
            ['email' => $request->email],
            [
                'name' => $request->name,
                'password' => Hash::make($randomPassword),
                'is_active' => false, // Account not active
                'role' => 'author',
            ]
        );

        // Create paper submission
        $paper = Paper::create([
            'author_id' => $user->id,
            'title' => $request->title,
            'abstract' => $request->abstract,
            'keywords' => $request->keywords,
            'track' => $request->track,
            'submission_option' => $request->submission_option,
            'affiliation' => $request->affiliation,
            'country' => $request->country,
            'phone' => $request->phone,
            'file_path' => $filePath,
            'file_disk' => 'local',
            'docx_file_path' => $docxFilePath,
            'docx_file_disk' => $docxFilePath ? 'local' : null,
            'status' => 'under_review',
            'submitted_at' => now(),
        ]);

        if ($user->wasRecentlyCreated) {
            $user->sendEmailVerificationNotification();
        }

        Mail::to($user->email)->send(new SubmissionConfirmation(
            $user,
            $paper,
            $user->wasRecentlyCreated ? $randomPassword : null,
        ));

        // Log in the user and redirect to the author dashboard
        Auth::login($user);

        return redirect()->to(route('filament.author.pages.dashboard'))->with('status', 'Paper submitted successfully and is under review. Your account is not yet active. Please check your email for login details.');
    }
}
