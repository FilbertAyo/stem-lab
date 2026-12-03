<?php

namespace App\Mail;

use App\Models\Competition;
use App\Models\CompetitionIdea;
use App\Models\CompetitionRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CompetitionIdeaReturnedToDraftMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Competition $competition,
        public CompetitionRegistration $registration,
        public CompetitionIdea $idea,
        public string $reason,
        public string $competitionUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your idea was returned to draft — '.$this->competition->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.competition-idea-returned-to-draft',
            with: [
                'teacherName' => $this->registration->resolvedTeacherName() ?: 'Teacher',
                'competitionName' => $this->competition->name,
                'schoolName' => $this->registration->resolvedSchoolName(),
                'ideaTitle' => $this->idea->problem_title ?: 'Untitled idea',
                'reason' => $this->reason,
                'competitionUrl' => $this->competitionUrl,
            ],
        );
    }
}
