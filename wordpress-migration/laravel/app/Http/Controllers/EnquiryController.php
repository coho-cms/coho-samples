<?php

namespace App\Http\Controllers;

use App\Content\Coho;
use App\Content\Form;
use App\Content\FormField;
use App\Content\FormLink;
use App\Content\Page;
use App\Library;
use App\Mail\Enquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * What somebody typed into a form. Coho has the form's words. This checks the answers, sends them
 * to the firm, and keeps none of them. Whatever goes wrong, the visitor is back on the page with
 * their answers still in it.
 */
class EnquiryController extends Controller
{
    /** The most that one address can send in a minute. */
    private const A_MINUTE = 5;

    public function __construct(
        private readonly Coho $coho,
        private readonly Library $library,
    )
    {
    }

    /** A form is sent to the address of the page that it is on. */
    public function send(Request $request): RedirectResponse
    {
        $form = $this->form($request) ?? abort(404);

        // A person cannot see this one. A program that fills in everything is told what it wants to hear.
        if ($request->filled('website'))
        {
            return self::back($request)->with('sent', $form->id);
        }

        $answers = $request->input('answers');
        $checked = Validator::make(['answers' => is_array($answers) ? $answers : []], self::rules($form), array_map(__(...), self::MESSAGES));
        if ($checked->fails())
        {
            return self::back($request)->withErrors($checked, $form->id);
        }

        $from = "enquiry {$request->ip()}";
        if (RateLimiter::tooManyAttempts($from, self::A_MINUTE))
        {
            return self::refused($request, __('You have sent several of these in a minute. Wait for one, and send this again.'));
        }
        if (!$this->deliver($form, $request, $checked->validated()['answers'] ?? []))
        {
            $phone = $this->library->settings()['phone'];

            return self::refused($request, $phone === null ? __('This could not be sent. Try again.') : __('This could not be sent. Try again, or ring us on :phone.', ['phone' => $phone]));
        }
        RateLimiter::increment($from);

        // Not back(), whose session would still have the answers in it.
        return self::to($request)->with('sent', $form->id);
    }

    /** Back to the form, with what was typed, and a reason that is about the whole of it. */
    public static function refused(Request $request, string $why): RedirectResponse
    {
        return self::back($request)->withErrors(['form' => $why], self::id($request));
    }

    /** The form that was sent, if it is on the page that it was sent from. */
    private function form(Request $request): ?Form
    {
        $route = $this->library->routes()[rawurldecode($request->getPathInfo())] ?? null;
        $page = $route === null ? null : $this->coho->byId($route['id'], depth: 1, locale: $route['locale']);
        foreach ($page instanceof Page ? $page->sections : [] as $section)
        {
            if ($section instanceof FormLink && $section->form instanceof Form && $section->form->id === self::id($request))
            {
                return $section->form;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $answers By the field's id. */
    private function deliver(Form $form, Request $request, array $answers): bool
    {
        $to = config('site.enquiries_to');
        if (!is_string($to) || $to === '')
        {
            Log::error('ENQUIRIES_TO is not set, so an enquiry was not sent.');

            return false;
        }

        $lines = [];
        $reply = null;
        foreach ($form->fields as $field)
        {
            $answer = trim((string) ($answers[$field->id] ?? ''));
            $lines[] = ['label' => $field->label ?? '', 'answer' => $answer];
            $reply ??= $field->kind === 'email' && $answer !== '' ? $answer : null;
        }
        try
        {
            Mail::to($to)->send(new Enquiry($form->title ?? 'Enquiry', $request->getPathInfo(), $lines, $reply));
        }
        catch (TransportExceptionInterface $problem)
        {
            report($problem);

            return false;
        }

        return true;
    }

    private const MESSAGES = [
        'required' => 'Fill this in.',
        'email' => 'This is not an email address.',
        'url' => 'This is not a web address. One begins with https://',
        'numeric' => 'This is not a number.',
        'date' => 'This is not a date.',
        'max' => 'This is too long. It can have :max characters.',
        'string' => 'This cannot be read.',
    ];

    /** @return array<string, list<string>> */
    private static function rules(Form $form): array
    {
        $rules = [];
        foreach ($form->fields as $field)
        {
            $rules["answers.{$field->id}"] = [$field->required === true ? 'required' : 'nullable', ...self::kind($field)];
        }

        return $rules;
    }

    /** @return list<string> */
    private static function kind(FormField $field): array
    {
        return match ($field->kind)
        {
            'paragraph' => ['string', 'max:5000'],
            'email' => ['string', 'email', 'max:254'],
            'phone' => ['string', 'max:40'],
            'address' => ['string', 'url:http,https', 'max:500'],
            'number' => ['numeric'],
            'date' => ['date'],
            default => ['string', 'max:400'],
        };
    }

    private static function back(Request $request): RedirectResponse
    {
        return self::to($request)->withInput($request->only('form', 'answers'));
    }

    /**
     * The form, on the page it is on. Not redirect(), which takes the slash off the address: the
     * slash would be put back by another redirect, and what is kept for one request would be gone.
     */
    private static function to(Request $request): RedirectResponse
    {
        $back = new RedirectResponse($request->getPathInfo() . '#form-' . self::id($request), 303);
        $back->setRequest($request);
        $back->setSession(resolve(Store::class));

        return $back;
    }

    private static function id(Request $request): string
    {
        $id = $request->input('form');

        return is_string($id) && preg_match('/^[a-z0-9-]{1,64}$/D', $id) === 1 ? $id : '';
    }
}
