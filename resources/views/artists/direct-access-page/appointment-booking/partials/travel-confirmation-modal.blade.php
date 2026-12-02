<div class="modal fade" id="travelConfirmationModal" tabindex="-1" aria-labelledby="travelConfirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content travel-modal-content">
            <div class="modal-header travel-modal-header">
                <h5 class="modal-title inner-title mb-0" id="travelConfirmationModalLabel">Artist is travelling</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="travel-modal-message" class="mb-3" style="color: #fff;"></p>

                <div class="travel-modal-box">
                    <h6 class="mb-2" id="travel-modal-destination" style="color: #fff;"></h6>
                    <p class="mb-1" id="travel-modal-dates" style="color: #FFD700;"></p>
                    <p class="mb-0 text-break" id="travel-modal-address" style="color: #cfcfcf;"></p>
                </div>
            </div>
            <div class="modal-footer travel-modal-footer">
                <button type="button" class="primary-btn" id="travel-modal-choose-another">
                    Choose Another Date
                </button>
                <button type="button" class="btn travel-modal-confirm" id="travel-modal-confirm">
                    Yes, Book at This Location
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    #travelConfirmationModal .travel-modal-content {
        background-color: #000000;
        border: 1px solid #505050;
        border-radius: 20px;
        padding: 10px;
    }

    #travelConfirmationModal .travel-modal-header {
        background: none;
        border-bottom: 1px solid #505050;
        padding: 20px 20px 15px;
    }

    #travelConfirmationModal .travel-modal-header .inner-title {
        color: #fff;
        font-size: 20px;
    }

    #travelConfirmationModal .modal-body {
        padding: 20px;
    }

    #travelConfirmationModal .travel-modal-box {
        border: 1px solid #505050;
        background-color: #0d0d0d;
        border-radius: 10px;
        padding: 16px;
    }

    #travelConfirmationModal .travel-modal-box h6 {
        font-size: 16px;
        font-weight: 600;
    }

    #travelConfirmationModal .travel-modal-footer {
        background: none;
        border-top: 1px solid #505050;
        padding: 15px 20px 20px;
        gap: 10px;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
    }

    #travelConfirmationModal .travel-modal-footer .btn,
    #travelConfirmationModal .travel-modal-footer .primary-btn,
    #travelConfirmationModal .travel-modal-footer .travel-modal-confirm {
        flex: 1 1 100%;
        min-width: 0;
    }

    @media (min-width: 576px) {
        #travelConfirmationModal .travel-modal-footer .btn,
        #travelConfirmationModal .travel-modal-footer .primary-btn,
        #travelConfirmationModal .travel-modal-footer .travel-modal-confirm {
            flex: 0 1 auto;
        }
    }

    #travelConfirmationModal .travel-modal-footer .travel-modal-confirm {
        background-color: #FFD700;
        border: 1px solid #FFD700;
        color: #020202;
    }

    #travelConfirmationModal .travel-modal-footer .travel-modal-confirm:hover {
        background-color: #e6c200;
        border: 1px solid #e6c200;
        color: #020202;
    }

    #travelConfirmationModal .travel-modal-footer .primary-btn:hover {
        background: none;
        border: 1px solid #323232;
        color: #fff;
    }
</style>

<script>
    window.showTravelConfirmation = function (travel, message, onConfirm, onCancel) {
        var modalEl = document.getElementById('travelConfirmationModal');
        if (!modalEl) {
            return;
        }

        document.getElementById('travel-modal-message').textContent = message || '';

        var addressParts = [];
        if (travel.address) addressParts.push(travel.address);
        if (travel.address_line_2) addressParts.push(travel.address_line_2);

        var locality = [];
        if (travel.city) locality.push(travel.city);
        if (travel.state) locality.push(travel.state);
        if (travel.zip_code) locality.push(travel.zip_code);
        if (travel.country) locality.push(travel.country);
        if (locality.length) addressParts.push(locality.join(', '));

        document.getElementById('travel-modal-destination').textContent = travel.destination_name || '';
        document.getElementById('travel-modal-dates').textContent =
            (travel.start_date ? 'From ' + travel.start_date : '') +
            (travel.end_date ? ' to ' + travel.end_date : '');
        document.getElementById('travel-modal-address').textContent = addressParts.join(' — ');

        var confirmBtn = document.getElementById('travel-modal-confirm');
        var cancelBtn = document.getElementById('travel-modal-choose-another');
        var instance = new bootstrap.Modal(modalEl);

        confirmBtn.replaceWith(confirmBtn.cloneNode(true));
        cancelBtn.replaceWith(cancelBtn.cloneNode(true));

        var freshConfirm = document.getElementById('travel-modal-confirm');
        var freshCancel = document.getElementById('travel-modal-choose-another');

        var hide = function () {
            instance.hide();
        };

        freshConfirm.addEventListener('click', function () {
            hide();
            if (typeof onConfirm === 'function') onConfirm();
        });

        freshCancel.addEventListener('click', function () {
            hide();
            if (typeof onCancel === 'function') onCancel();
        });

        instance.show();
    };
</script>
