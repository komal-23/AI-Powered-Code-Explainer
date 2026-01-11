$(document).ready(function() {
    let history = []; // Store multiple explanations

    $('#codeForm').on('submit', function(e) {
        e.preventDefault();
        const code = $('#code').val();
        // const language = $('#language').val();

        // AJAX call to PHP backend
        $.ajax({
            url: 'app.php',
            type: 'POST',
            data: { code: code},
            success: function(data) {
                // const data = JSON.parse(response);
                console.log({data});
                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }

                // Display explanation
                $('#explanation').text(data.explanation);

                // Highlight code: Use Prism.js and apply custom highlights for key parts
                // const langClass = language === 'python' ? 'language-python' : 'language-javascript';
                $('#highlightedCode').removeClass().text(code);
                Prism.highlightElement(document.getElementById('highlightedCode'));

                // Apply custom highlighting for key parts (e.g., wrap in <mark>)
                let highlightedHtml = $('#highlightedCode').html();
                data.keyParts.forEach(part => {
                    // Simple regex replacement for functions/blocks (adjust based on AI output)
                    const regex = new RegExp(`(${part})`, 'g');
                    highlightedHtml = highlightedHtml.replace(regex, '<mark>$1</mark>');
                });
                $('#highlightedCode').html(highlightedHtml);
                history.push({ code: code, explanation: data.explanation, keyParts: data.keyParts });
                updateHistory();
            },
            error: function() {
                alert('Failed to get explanation.');
            }
        });
    });

    function updateHistory() {
        $('#historyList').empty();
        history.forEach((item, index) => {
            $('#historyList').append(`<li><strong>Snippet ${index + 1}:</strong> ${item.explanation}</li>`);
        });
    }
});