{{-- A form. Its words are an entry, and EnquiryController does what is done with the answers. --}}
@use('App\Content\Form')
@if ($section->form instanceof Form)
    @php
        $form = $section->form;
        $problems = $errors->getBag($form->id);
        // What was typed, if it was typed into this one.
        $typed = old('form') === $form->id ? (array) old('answers') : [];
    @endphp
    <div class="form" id="form-{{ $form->id }}">
        @if (session('sent') === $form->id)
            <p class="said" role="status">{{ $form->thanks ?? __('Thank you.') }}</p>
        @else
            @if ($problems->any())
                <p class="problem" role="alert">{{ $problems->first('form') ?: __('This has not been sent yet. Look at the answers that are marked.') }}</p>
            @endif
            <form method="post" action="{{ $holder->path }}" aria-label="{{ $form->title }}">
                @csrf
                <input type="hidden" name="form" value="{{ $form->id }}">
                <div class="trap" aria-hidden="true">
                    <label for="website-{{ $form->id }}">{{ __('Leave this empty') }}</label>
                    <input id="website-{{ $form->id }}" name="website" tabindex="-1" autocomplete="off">
                </div>
                @foreach ($form->fields as $field)
                    @php
                        $id = "{$form->id}-{$field->id}";
                        $value = is_string($typed[$field->id] ?? null) ? $typed[$field->id] : '';
                        $problem = $problems->first("answers.{$field->id}");
                        $types = ['email' => 'email', 'phone' => 'tel', 'address' => 'url', 'number' => 'number', 'date' => 'date'];
                        $fills = ['email' => 'email', 'phone' => 'tel', 'address' => 'url'];
                    @endphp
                    <div class="field">
                        <label for="{{ $id }}">{{ $field->label }}@if ($field->required !== true) <span>({{ __('optional') }})</span>@endif</label>
                        @if ($field->kind === 'paragraph')
                            <textarea id="{{ $id }}" name="answers[{{ $field->id }}]" rows="6" maxlength="5000" @required($field->required === true) @if ($problem !== '') aria-invalid="true" aria-describedby="{{ $id }}-problem" @endif>{{ $value }}</textarea>
                        @else
                            <input id="{{ $id }}" name="answers[{{ $field->id }}]" type="{{ $types[$field->kind] ?? 'text' }}" value="{{ $value }}" @required($field->required === true) @isset($fills[$field->kind]) autocomplete="{{ $fills[$field->kind] }}" @endisset @if ($field->kind === 'number') step="any" @endif @if ($problem !== '') aria-invalid="true" aria-describedby="{{ $id }}-problem" @endif>
                        @endif
                        @if ($problem !== '')
                            <p class="problem" id="{{ $id }}-problem">{{ $problem }}</p>
                        @endif
                    </div>
                @endforeach
                <button class="button">{{ $form->submitLabel ?? __('Send') }}</button>
            </form>
        @endif
    </div>
@endif
