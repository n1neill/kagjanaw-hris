using System.Text.Json;
using KagjanawKiosk.Matching;

namespace KagjanawKiosk.Sync;

/// <summary>
/// The last office hours received from the HRIS, kept on disk so the kiosk
/// shows the right time-in/out label right after a restart, even offline.
/// Not secret, so stored as plain JSON.
/// </summary>
public sealed class OfficeHoursCache(string file)
{
    public OfficeHours? Load()
    {
        try
        {
            var hours = File.Exists(file) ? JsonSerializer.Deserialize<OfficeHours>(File.ReadAllBytes(file), HrisClient.Json) : null;

            return hours is not null && hours.IsValid() ? hours : null;
        }
        catch (Exception exception) when (exception is JsonException or IOException)
        {
            return null;
        }
    }

    public void Save(OfficeHours hours) =>
        File.WriteAllBytes(file, JsonSerializer.SerializeToUtf8Bytes(hours, HrisClient.Json));
}
