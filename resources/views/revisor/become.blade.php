<x-layouts.app :title="__('ui.becomeRevisor')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded shadow p-5">
                <h1 class="text-secondary">{{ __('ui.becomeRevisor') }}</h1>
                <p class="lead">
                    {{ __('ui.becomeRevisorLead') }}
                </p>

                <form id="become-revisor-form" action="{{  route('revisor.becomeMail')  }}" method="POST" class="mt-5"
                      enctype="multipart/form-data">
                    @csrf
                    <div class="d-flex flex-column gap-3">

                        <div>
                            <label for="why">{{ __('ui.becomeRevisorWhy') }}</label>
                            <textarea name="why" id="why" class="form-control"></textarea>
                            @error('why') <span class="text-danger small">{{ $message }}</span>@enderror
                        </div>

                        <div>
                            <label for="pastExperience">{{ __('ui.becomeRevisorExperience') }}</label>
                            <textarea name="pastExperience" id="pastExperience" class="form-control"></textarea>
                            @error('pastExperience') <span class="text-danger small">{{ $message }}</span>@enderror
                        </div>

                        <div>
                            <x-ui.form-field type="file" label="{{ __('ui.becomeRevisorCv') }}" name="curriculum"
                                          accept="application/pdf, application/msword, application/vnd.openxmlformats-officedocument.wordprocessingml.document"/>
                            <p class="small text-body-secondary ps-1">{{ __('ui.becomeRevisorCvHint') }}</p>
                        </div>
                        <div class="mt-3">
                            <button type="submit" id="become-revisor-submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.sendRequest') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
