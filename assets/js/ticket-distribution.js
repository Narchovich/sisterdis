const toast = document.getElementById("toast");

function showToast(message){

    toast.querySelector("span").innerText = message;

    toast.classList.add("show");

    setTimeout(() => {

        toast.classList.remove("show");

    }, 3000);
}


/* PDF */
const pdfBtn = document.getElementById("downloadPdf");

if(pdfBtn){

    pdfBtn.addEventListener("click", () => {

        showToast("Fitur download PDF akan segera tersedia.");

    });

}


/* Kirim Ulang */
const resendBtn = document.getElementById("resendTicket");

if(resendBtn){

    resendBtn.addEventListener("click", () => {

        showToast("Tiket berhasil dikirim ulang.");

    });

}