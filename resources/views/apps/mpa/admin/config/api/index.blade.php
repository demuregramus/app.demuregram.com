@extends('adminLayout::index')

@section('pageContent')
	<div class="mb-4">
		<x-page-title titleText=" {{ __('admin/config.api_settings') }}"></x-page-title>
		<x-page-desc>
			{{ __('admin/config.api_settings_desc') }}
		</x-page-desc>
	</div>

	<x-sided-content>
		<x-slot:sideContent>
			<x-config.readonly-notice></x-config.readonly-notice>
		</x-slot:sideContent>

		<div class="flex flex-col gap-6">
			<x-config.env
				name="APP_API_KEY"
				description="{{ __('admin/config.captions.api_key') }}"
				value="{{ config('app.api_key') }}"/>

			<x-config.env
				name="VAST_TAG_URL"
				description="Set the default VAST XML ad server tag URL for video player ad streams (pre/mid/post-rolls)"
				value="{{ config('ads.vast_tag_url') }}"/>

			<x-config.env
				name="DOMAIN_VERIFICATION_HTML"
				description="HTML verification meta tags or link tags (e.g. for Google, ad networks, etc.)"
				value="{{ config('ads.domain_verification_html') }}"/>

			<x-config.env
				name="HEADER_INJECTION"
				description="Header script / css injection tags for ad network scripts and custom headers"
				value="{{ config('ads.header_injection') }}"/>
		</div>
	</x-sided-content>
@endsection