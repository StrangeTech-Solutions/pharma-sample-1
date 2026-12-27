<label>Name<input required name="name" autocomplete="name" value="{{old('name',auth()->user()?->name)}}"></label>
<label>Email<input type="email" required name="email" autocomplete="email" value="{{old('email',auth()->user()?->email)}}"></label>
<p class="wide">Use 12–72 characters with uppercase, lowercase, numbers and symbols.</p>
<label>New password<input type="password" name="password" autocomplete="new-password" @required(!auth()->check())></label>
<label>Confirm password<input type="password" name="password_confirmation" autocomplete="new-password" @required(!auth()->check())></label>
