@section('content')
<div style="max-width:800px;margin:40px auto;">
    <h2>Shop Product Report</h2>

    @if(session('error'))
        <div style="color:red;">{{ session('error') }}</div>
    @endif

    <form method="POST" action="/products/report/generate">
        @csrf

        <div style="margin:10px 0;">
            <label for="shop_id">Select shop</label>
            <select name="shop_id" id="shop_id" required>
                @foreach($shops as $s)
                    <option value="{{ $s->id }}">{{ $s->shop_domain }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit">Generate Product Report PDF</button>
    </form>
</div>