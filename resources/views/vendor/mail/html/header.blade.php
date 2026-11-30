@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ asset('img/logo-jualaninsight.png') }}" class="logo" alt="JualanInsight">
<span style="display: block; font-family: Fraunces, Georgia, serif; font-size: 22px; font-weight: 700; color: #14532d;">{{ $slot }}</span>
</a>
</td>
</tr>
