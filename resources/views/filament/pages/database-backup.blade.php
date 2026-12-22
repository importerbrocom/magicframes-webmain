<x-filament-panels::page>
  <div style="display:flex;flex-direction:column;gap:1rem;max-width:640px">
    <p>Download a full backup of the website database as a <strong>.sql</strong> file. It includes the pages, blog posts, services, galleries, enquiries and admin accounts.</p>
    <p style="color:#8a817a;font-size:.9rem">Keep the file somewhere safe. It contains customer details and password hashes, so do not share it. The file is created when you press the button and is not kept on the server.</p>
    <div>
      <x-filament::button tag="a" href="{{ route('admin.backup.download') }}" icon="heroicon-o-arrow-down-tray">Download database backup</x-filament::button>
    </div>
  </div>
</x-filament-panels::page>
