<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Rent Price Changed</title>
</head>
<body style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f4; margin: 0; padding: 30px;">

    <table align="center" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.08);">
        <tr>
            <td style="padding: 30px 40px 20px 40px;">
                <h2 style="margin: 0 0 10px; color: #2c3e50; font-size: 24px;">📢 Rent Price Alert</h2>
                <p style="color: #555; font-size: 16px; margin: 0;">We detected a change in rent price for the following MLS listing.</p>
            </td>
        </tr>

        <tr>
            <td style="padding: 20px 40px;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="color: #888888; font-size: 14px;">MLS Number:</td>
                        <td style="color: #2c3e50; font-size: 16px; font-weight: bold;">{{ $mlsNumber }}</td>
                    </tr>
                    <tr>
                        <td style="color: #888888; font-size: 14px;">Old Rent:</td>
                        <td style="color: #e74c3c; font-size: 16px;">${{ number_format($oldRent, 2) }}</td>
                    </tr>
                    <tr>
                        <td style="color: #888888; font-size: 14px;">New Rent:</td>
                        <td style="color: #27ae60; font-size: 16px;">${{ number_format($newRent, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td style="padding: 20px 40px 30px 40px;">
                <a href="{{ $url }}" target="_blank"
                   style="display: inline-block; padding: 12px 24px; background-color: #3498db; color: #ffffff; text-decoration: none; border-radius: 6px; font-size: 16px;">
                    🔗 View Listing on Realtor.ca
                </a>
            </td>
        </tr>

        <tr>
            <td style="padding: 0 40px 30px 40px; color: #aaaaaa; font-size: 12px; text-align: center;">
                This is an automated email — please do not reply.
            </td>
        </tr>
    </table>

</body>
</html>
