<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eSewa Payment Gateway (Dummy)</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: "Inter", sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md border border-green-400">
        <div class="flex justify-center mb-6">
            <img src="https://placehold.co/120x40/4CAF50/ffffff?text=eSewa" 
                 alt="eSewa Logo" 
                 class="h-10 rounded-md">
        </div>
        <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">Complete your Payment</h1>

        <div class="mb-4">
            <label for="displayAmount" class="block text-gray-700 text-sm font-semibold mb-2">
                Amount to Pay (NPR)
            </label>
            <input type="number" id="displayAmount" value="0.00" step="0.01" min="0.01"
                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500 text-lg font-bold text-center"
                placeholder="e.g., 500.00">
        </div>

        <div class="mb-4">
            <label for="mobileNumber" class="block text-gray-700 text-sm font-semibold mb-2">
                eSewa Registered Mobile No.
            </label>
            <input type="tel" id="mobileNumber" value="98XXXXXXXX"
                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500"
                placeholder="e.g., 98XXXXXXXX" pattern="[0-9]{10}" title="Please enter a 10-digit mobile number">
        </div>

        <div class="mb-6">
            <label for="mpin" class="block text-gray-700 text-sm font-semibold mb-2">MPIN</label>
            <input type="password" id="mpin" value="1234" maxlength="4"
                class="shadow-sm appearance-none border rounded-lg w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500"
                placeholder="****">
        </div>

        <div class="flex space-x-4">
            <button id="confirmPayButton"
                class="flex-1 bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-opacity-75 transition duration-300 ease-in-out transform hover:scale-105">
                Confirm Payment
            </button>
            <button id="cancelPayButton"
                class="flex-1 bg-red-500 hover:bg-red-600 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-opacity-75 transition duration-300 ease-in-out transform hover:scale-105">
                Cancel
            </button>
        </div>

        <div id="processingMessage" class="hidden mt-6 text-center text-blue-600 font-semibold">
            Processing your payment...
        </div>
        <div id="errorMessage" class="hidden mt-4 text-center text-red-600 font-semibold">
            Payment failed. Please try again.
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const displayAmount = document.getElementById('displayAmount');
            const mobileNumberInput = document.getElementById('mobileNumber');
            const mpinInput = document.getElementById('mpin');
            const confirmPayButton = document.getElementById('confirmPayButton');
            const cancelPayButton = document.getElementById('cancelPayButton');
            const processingMessage = document.getElementById('processingMessage');
            const errorMessage = document.getElementById('errorMessage');

            confirmPayButton.addEventListener('click', function() {
                const amount = parseFloat(displayAmount.value);
                const mobile = mobileNumberInput.value.trim();
                const mpin = mpinInput.value.trim();

                // Input validation
                if (isNaN(amount) || amount <= 0) {
                    alert('Please enter a valid amount to pay.');
                    displayAmount.focus();
                    return;
                }
                if (mobile === '' || mpin === '') {
                    alert('Please enter your mobile number and MPIN.');
                    return;
                }
                if (mobile.length !== 10 || isNaN(mobile)) {
                    alert('Please enter a valid 10-digit mobile number.');
                    return;
                }
                if (mpin.length !== 4 || isNaN(mpin)) {
                    alert('Please enter a valid 4-digit MPIN.');
                    return;
                }

                // Disable buttons and show processing message
                confirmPayButton.disabled = true;
                cancelPayButton.disabled = true;
                confirmPayButton.textContent = 'Processing...';
                processingMessage.classList.remove('hidden');
                errorMessage.classList.add('hidden');

                // Simulate payment response (replace with real API later)
                setTimeout(() => {
                    const isPaymentSuccessful = true; // <-- Change to false to test failure

                    if (isPaymentSuccessful) {
                        alert('Payment Successful! Redirecting...');
                        window.location.href = 'index2.html?status=success&amount=' + amount.toFixed(2);
                    } else {
                        alert('Payment Failed! Please try again.');
                        confirmPayButton.disabled = false;
                        cancelPayButton.disabled = false;
                        confirmPayButton.textContent = 'Confirm Payment';
                        processingMessage.classList.add('hidden');
                        errorMessage.classList.remove('hidden');
                    }
                }, 2000);
            });

            cancelPayButton.addEventListener('click', function() {
                alert('Payment cancelled. Redirecting back...');
                window.location.href = 'index2.html?status=cancelled';
            });
        });
    </script>
</body>
</html>
