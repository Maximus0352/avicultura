@props(['du' => null, 'au' => null])
<label class="ctl d"><span>Du</span><input type="date" name="du" value="{{ $du ?? (is_string(request('du')) ? request('du') : '') }}" aria-label="Du"></label>
<label class="ctl d"><span>Au</span><input type="date" name="au" value="{{ $au ?? (is_string(request('au')) ? request('au') : '') }}" aria-label="Au"></label>
