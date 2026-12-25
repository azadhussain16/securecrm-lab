{{-- SECURITY LAB (SCL-INJ-03): rich-text note rendered WITHOUT escaping. Vulnerable mode only. --}}
<div class="small mt-1 rich-text">{!! $activity->description !!}</div>
