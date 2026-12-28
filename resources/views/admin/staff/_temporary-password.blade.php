<label class="adm-label" for="password">Temporary password</label>
<input id="password" name="password" type="text" autocomplete="off" autocapitalize="none" spellcheck="false" {{ $required ?? 'required' }} class="mt-1 w-full max-w-sm adm-input" aria-describedby="password_help">
<p id="password_help" class="adm-help">At least {{ \App\Support\PasswordRules::STAFF_MIN }} characters, with a letter and a number. Give it to them yourself. They must choose their own when they log in.</p>
