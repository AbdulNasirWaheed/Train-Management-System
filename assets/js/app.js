document.addEventListener('DOMContentLoaded', () => {
    const seatMap = document.querySelector('[data-seat-map]');
    const passengerContainer = document.querySelector('[data-passenger-container]');
    const selectedCount = document.querySelector('[data-selected-count]');
    const totalAmount = document.querySelector('[data-total-amount]');

    if (!seatMap || !passengerContainer) {
        return;
    }

    const fare = Number(seatMap.dataset.fare || 0);

    function passengerRow(seatNumber) {
        const wrapper = document.createElement('div');
        wrapper.className = 'surface p-3 mb-3';
        wrapper.dataset.passengerSeat = seatNumber;
        wrapper.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3">
                <strong>Passenger for Seat ${seatNumber}</strong>
                <span class="badge text-bg-light">Seat ${seatNumber}</span>
            </div>
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label">Passenger Name</label>
                    <input type="text" name="passengers[${seatNumber}][name]" class="form-control" required maxlength="120">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Age</label>
                    <input type="number" name="passengers[${seatNumber}][age]" class="form-control" required min="1" max="120">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Gender</label>
                    <select name="passengers[${seatNumber}][gender]" class="form-select" required>
                        <option value="">Select</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
        `;

        return wrapper;
    }

    function refreshPassengers() {
        const selectedSeats = Array.from(seatMap.querySelectorAll('input[type="checkbox"]:checked'))
            .map((input) => input.value)
            .sort((a, b) => Number(a) - Number(b));

        passengerContainer.innerHTML = '';
        selectedSeats.forEach((seat) => passengerContainer.appendChild(passengerRow(seat)));

        if (selectedCount) {
            selectedCount.textContent = selectedSeats.length;
        }

        if (totalAmount) {
            totalAmount.textContent = `Rs ${(selectedSeats.length * fare).toFixed(2)}`;
        }
    }

    seatMap.addEventListener('change', refreshPassengers);
    refreshPassengers();
});
